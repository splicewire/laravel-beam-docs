<?php

namespace Splicewire\Beam\Docs\Tests\Scribe;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Knuckles\Camel\Extraction\ExtractedEndpointData;
use Knuckles\Camel\Output\OutputEndpointData;
use Knuckles\Scribe\Extracting\Extractor;
use Knuckles\Scribe\Tools\DocumentationConfig;
use Knuckles\Scribe\Writing\OpenApiSpecGenerators\BaseGenerator;
use Rushing\DataFilters\Options\OptionsRegistry;
use Rushing\DataFilters\Query\ResourceQuery;
use Rushing\DataFilters\Registry\ResourceDefinition;
use Rushing\DataFilters\Registry\ResourceRegistry;
use Rushing\DataFilters\SavedFilters\SavedFilter;
use Rushing\LaravelDataSchemasScribe\OpenApi\DataSchemaGenerator;
use Schemastud\Frame\Contracts\ResourceRegistry as FrameResources;
use Schemastud\Frame\Contracts\ResourceSummaryProvider;
use Schemastud\Frame\Data\SummaryResponseData;
use Schemastud\Frame\Registry\FormMode;
use Schemastud\Frame\Registry\NavMetadata;
use Schemastud\Frame\Registry\ResourceDefinition as FrameResourceDefinition;
use Schemastud\Frame\Routing\ResourceRoutes;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Docs\Tests\TestCase;
use Splicewire\Beam\Particle\Backing\DeclaredFacet;
use Splicewire\Beam\Particle\Backing\DeclaresFilterVocabulary;
use Splicewire\Beam\Particle\Backing\FilterVocabulary;
use Splicewire\Beam\Particle\ParticleResource;
use Splicewire\Beam\Particle\ParticleResourceRegistry;
use Splicewire\Beam\Scribe\Strategies\ParticleUrlParameterStrategy;

class RegistryRouteFilterData extends Data
{
    public function __construct(public ?string $title = null) {}
}

class RegistryRouteQuery extends ResourceQuery {}

class RegistryRouteBacking implements DeclaresFilterVocabulary
{
    public function filterVocabulary(): FilterVocabulary
    {
        return FilterVocabulary::of(DeclaredFacet::exact('owner', options: 'paper-owners'));
    }
}

enum RegistryRouteChoice: string
{
    case First = 'first';
    case Second = 'second';
}

class RegistryRouteChoiceController
{
    public function show(RegistryRouteChoice $choice): void {}
}

class RegistryRouteSummaryProvider implements ResourceSummaryProvider
{
    public static int $calls = 0;

    public function summary(FrameResourceDefinition $resource): SummaryResponseData
    {
        self::$calls++;

        return new SummaryResponseData($resource->key, $resource->nav->label, null, []);
    }
}

class RegistryRouteUnrelatedResourceController
{
    public function show(string $resource): void {}
}

class RegistryRouteParametersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Metadata fixtures declare their narrow guest projection; production read gates remain active.
        foreach (['papers' => 'papers', 'journals' => 'papers', 'threads' => 'threads'] as $key => $resource) {
            app(ResourceRegistry::class)->registerDefinition(new ResourceDefinition(
                key: $key, data: RegistryRouteFilterData::class, query: RegistryRouteQuery::class,
                model: User::class, resource: $resource,
            ));
        }
        foreach (['papers', 'threads'] as $key) {
            app(ParticleResourceRegistry::class)->register(new ParticleResource(
                key: $key, backing: User::class, data: RegistryRouteFilterData::class,
                publicRead: RegistryRouteFilterData::class,
                query: RegistryRouteQuery::class, label: ucfirst($key),
            ));
        }
        ResourceRoutes::filters(at: 'publications', names: 'publications', defaults: ['resource' => 'papers']);
    }

    private function endpoint(string $path): ExtractedEndpointData
    {
        $route = Route::getRoutes()->match(Request::create($path));
        $config = new DocumentationConfig([
            'strategies' => [
                'metadata' => [],
                'urlParameters' => (require __DIR__.'/../../stubs/scribe/scribe.php')['strategies']['urlParameters'],
                'queryParameters' => [], 'bodyParameters' => [], 'headers' => [], 'responses' => [], 'responseFields' => [],
            ],
        ]);

        return (new Extractor($config))->processRoute($route, []);
    }

    public function test_summary_resource_selectors_use_registry_vocabulary_without_running_providers(): void
    {
        $particles = app(ParticleResourceRegistry::class);
        $particles->register(new ParticleResource(
            key: 'summarized-papers', backing: User::class, data: RegistryRouteFilterData::class,
            publicRead: RegistryRouteFilterData::class,
            label: 'Summarized papers', summaryProvider: RegistryRouteSummaryProvider::class,
        ));
        app(FrameResources::class)->register('plain-records', new FrameResourceDefinition(
            key: 'plain-records', model: User::class, data: RegistryRouteFilterData::class,
            creatable: false, query: null, editData: null, policy: null, form: FormMode::Bare,
            nav: new NavMetadata('Plain records'), summaryProvider: null,
        ));
        $particles->loadRealmMap(['user' => ['summarized-papers', 'plain-records']]);
        $resolutions = 0;
        RegistryRouteSummaryProvider::$calls = 0;
        $this->app->bind(RegistryRouteSummaryProvider::class, function () use (&$resolutions): RegistryRouteSummaryProvider {
            $resolutions++;

            return new RegistryRouteSummaryProvider;
        });
        ResourceRoutes::summary(at: 'custom-library/{resource}', names: 'library-metrics', defaults: ['realm' => 'user']);

        $endpoint = $this->endpoint('/custom-library/summarized-papers/summary');
        $this->assertSame('custom-library/{resource}/summary', $endpoint->uri);
        $this->assertSame('user', $endpoint->route->defaults['realm']);
        $this->assertSame(['resource'], array_keys($endpoint->urlParameters));
        $parameter = $endpoint->urlParameters['resource'];
        $keys = array_map(fn ($definition) => $definition->key, app(FrameResources::class)->all());
        $this->assertSame($keys, $parameter->enumValues);
        $this->assertContains('summarized-papers', $parameter->enumValues);
        $this->assertContains('threads', $parameter->enumValues);
        $this->assertContains('plain-records', $parameter->enumValues);
        $this->assertContains($parameter->example, $keys);
        $this->assertStringContainsString('registered resource key', $parameter->description);
        $this->assertStringContainsString('not available for every resource', $parameter->description);

        $output = new OutputEndpointData($endpoint->toArray());
        $bridge = new DataSchemaGenerator(new DocumentationConfig([]));
        $operation = $bridge->pathItem([], [], $output);
        $this->assertSame($keys, $operation['parameters'][0]['schema']['enum']);
        $this->assertSame('resource', $operation['parameters'][0]['name']);
        $this->assertSame(0, $resolutions);
        $this->assertSame(0, RegistryRouteSummaryProvider::$calls);

        $this->getJson('/custom-library/summarized-papers/summary')->assertOk()->assertJsonPath('key', 'summarized-papers');
        $this->getJson('/custom-library/plain-records/summary')->assertNotFound();
        $this->getJson('/custom-library/unknown/summary')->assertNotFound();
        $this->assertSame(1, $resolutions);
        $this->assertSame(1, RegistryRouteSummaryProvider::$calls);
    }

    public function test_guest_filter_metadata_requires_an_explicit_public_read_projection(): void
    {
        app(ParticleResourceRegistry::class)->register(new ParticleResource(
            key: 'private-papers', backing: User::class, data: RegistryRouteFilterData::class,
            query: RegistryRouteQuery::class, label: 'Private papers',
        ));

        $this->getJson('/frame/resources/private-papers/filters/schema')->assertForbidden();
    }

    public function test_an_unrelated_resource_parameter_does_not_acquire_frame_vocabulary(): void
    {
        Route::get('unrelated/{resource}/summary', [RegistryRouteUnrelatedResourceController::class, 'show']);
        $endpoint = $this->endpoint('/unrelated/papers/summary');
        $strategy = new ParticleUrlParameterStrategy(new DocumentationConfig([]));

        $this->assertNull($strategy($endpoint));
        $this->assertArrayNotHasKey('dataPathParameterSchemas', $endpoint->custom);
        $this->assertEmpty($endpoint->urlParameters['resource']->enumValues);
    }

    public function test_closure_routes_can_publish_native_enum_parameters(): void
    {
        Route::get('closure-choices/{choice}', fn (RegistryRouteChoice $choice): string => $choice->value);
        $endpoint = $this->endpoint('/closure-choices/first');
        $this->assertSame(['first', 'second'], $endpoint->urlParameters['choice']->enumValues);
    }

    public function test_filter_variant_enum_reaches_openapi_and_agrees_with_the_route(): void
    {
        $endpoint = $this->endpoint('/publications/filters/journals/schema');
        $this->assertSame(['variant'], array_keys($endpoint->urlParameters));
        $this->assertSame(['journals', 'papers'], $endpoint->urlParameters['variant']->enumValues);
        $this->assertSame('journals', $endpoint->urlParameters['variant']->example);
        $output = new OutputEndpointData($endpoint->toArray());
        $base = new BaseGenerator(new DocumentationConfig([]));
        $bridge = new DataSchemaGenerator(new DocumentationConfig([]));
        $parameters = $base->pathParameters([], [$output], $output->urlParameters);
        $parameters = $bridge->pathParameters($parameters, [$output], $output->urlParameters);
        $this->assertSame(['journals', 'papers'], $parameters['variant']['schema']['enum']);
        $operation = $bridge->pathItem([], [], $output);
        $this->assertSame(['journals', 'papers'], $operation['parameters'][0]['schema']['enum']);
        $this->getJson('/publications/filters/journals/schema')->assertOk();
        $this->getJson('/publications/filters/threads/schema')->assertNotFound();
        $this->getJson('/publications/filters/Unknown/schema')->assertNotFound();
    }

    public function test_the_frame_mount_reads_variant_by_name_and_keeps_resource_dependency(): void
    {
        $endpoint = $this->endpoint('/frame/resources/papers/filters/journals/schema');
        $this->assertSame(['resource', 'variant'], array_keys($endpoint->urlParameters));
        $this->assertContains('papers', $endpoint->urlParameters['resource']->enumValues);
        $this->assertContains('threads', $endpoint->urlParameters['resource']->enumValues);
        $this->assertNotContains('journals', $endpoint->urlParameters['resource']->enumValues);
        $this->assertStringContainsString('depends on the resource', $endpoint->urlParameters['variant']->description);
        $this->getJson('/frame/resources/papers/filters/journals/schema')->assertOk();
        $this->getJson('/frame/resources/papers/filters/threads/schema')->assertNotFound();
        $this->getJson('/frame/resources/papers/filters/variants')->assertJsonPath('data.variants.0.key', 'journals');
    }

    public function test_schema_resources_include_declarations_without_a_filter_dto(): void
    {
        app(ParticleResourceRegistry::class)->register(new ParticleResource(
            key: 'queue', backing: RegistryRouteBacking::class, data: RegistryRouteFilterData::class,
            publicRead: RegistryRouteFilterData::class, readOnly: true, label: 'Queue',
        ));
        app(ParticleResourceRegistry::class)->register(new ParticleResource(
            key: 'unfiltered', backing: User::class, data: RegistryRouteFilterData::class,
            publicRead: RegistryRouteFilterData::class, label: 'Unfiltered',
        ));
        $schema = $this->endpoint('/frame/resources/queue/filters/schema');
        $this->assertContains('queue', $schema->urlParameters['resource']->enumValues);
        $this->assertContains('unfiltered', $schema->urlParameters['resource']->enumValues);
        $variants = $this->endpoint('/frame/resources/papers/filters/variants');
        $this->assertContains('queue', $variants->urlParameters['resource']->enumValues);
        $this->assertContains('unfiltered', $variants->urlParameters['resource']->enumValues);
        $this->getJson('/frame/resources/queue/filters/schema')->assertOk();
        $this->getJson('/frame/resources/unfiltered/filters/schema')->assertOk();
        $this->getJson('/frame/resources/queue/filters/variants')->assertOk()->assertJsonPath('data.variants', []);
        $this->getJson('/frame/resources/unfiltered/filters/variants')->assertOk()->assertJsonPath('data.variants', []);
    }

    public function test_options_document_handles_without_resolving_option_rows(): void
    {
        app(ParticleResourceRegistry::class)->register(new ParticleResource(
            key: 'queue', backing: RegistryRouteBacking::class, data: RegistryRouteFilterData::class,
            publicRead: RegistryRouteFilterData::class, readOnly: true, label: 'Queue',
        ));
        $resolutions = 0;
        app(OptionsRegistry::class)->register('paper-owners', function () use (&$resolutions): array {
            $resolutions++;

            return [];
        });
        app(OptionsRegistry::class)->register('other-owners', fn (): array => []);
        $endpoint = $this->endpoint('/frame/resources/queue/filters/options/paper-owners');
        $this->assertContains('queue', $endpoint->urlParameters['resource']->enumValues);
        $this->assertContains('paper-owners', $endpoint->urlParameters['ref']->enumValues);
        $this->assertNull($endpoint->urlParameters['ref']->example);
        $this->assertSame(0, $resolutions);
        $this->getJson('/frame/resources/queue/filters/options/other-owners')->assertNotFound();
        $this->getJson('/frame/resources/queue/filters/options/paper-owners')->assertOk();
        $this->assertSame(1, $resolutions);
    }

    public function test_saved_filter_id_is_not_described_as_the_parent_resource_id(): void
    {
        $endpoint = $this->endpoint('/frame/resources/saved-filters/records/00000000-0000-4000-8000-000000000000');
        $this->assertSame(['resource', 'id'], array_keys($endpoint->urlParameters));
        $this->assertSame('The resource record ID.', $endpoint->urlParameters['id']->description);
        $this->assertContains('saved-filters', $endpoint->urlParameters['resource']->enumValues);
    }

    public function test_unrelated_model_resolution_does_not_break_variant_discovery(): void
    {
        app(ResourceRegistry::class)->registerDefinition(new ResourceDefinition(
            key: 'broken', data: RegistryRouteFilterData::class, query: 'MissingQuery', resource: 'broken',
        ));
        $endpoint = $this->endpoint('/publications/filters/journals/schema');
        $this->assertSame(['journals', 'papers'], $endpoint->urlParameters['variant']->enumValues);
        $this->getJson('/publications/filters/variants')->assertOk()->assertJsonCount(2, 'data.variants');
    }

    public function test_native_enum_path_parameters_reach_the_same_openapi_bridge(): void
    {
        Route::get('choices/{choice}', [RegistryRouteChoiceController::class, 'show']);
        $endpoint = $this->endpoint('/choices/first');
        $this->assertSame(['first', 'second'], $endpoint->urlParameters['choice']->enumValues);
        $output = new OutputEndpointData($endpoint->toArray());
        $operation = (new DataSchemaGenerator(new DocumentationConfig([])))->pathItem([], [], $output);
        $this->assertSame(['first', 'second'], $operation['parameters'][0]['schema']['enum']);
    }

    public function test_frame_saved_filter_actions_read_the_id_by_name(): void
    {
        Schema::create('saved_filters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('resource');
            $table->string('owner_type');
            $table->unsignedBigInteger('owner_id');
            $table->json('query_parameters')->nullable();
            $table->string('visibility');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
        $user = new User;
        $user->setRawAttributes(['id' => 42]);
        $this->actingAs($user);
        $saved = SavedFilter::create([
            'name' => 'Reading list', 'resource' => 'papers', 'owner_type' => $user->getMorphClass(),
            'owner_id' => 42, 'visibility' => 'private',
        ]);
        $uri = '/frame/resources/saved-filters/records/'.$saved->id;
        $this->getJson($uri)->assertOk()->assertJsonPath('data.name', 'Reading list');
        $this->putJson($uri, ['name' => 'Revised list'])->assertOk()->assertJsonPath('data.name', 'Revised list');
        $this->deleteJson($uri)->assertNoContent();
        $this->getJson($uri)->assertNotFound();
    }

    public function test_empty_vocabulary_remains_impossible_in_openapi(): void
    {
        ResourceRoutes::filters(at: 'empty', names: 'empty', defaults: ['resource' => 'unknown']);
        $endpoint = $this->endpoint('/empty/filters/anything/schema');
        $this->assertNull($endpoint->urlParameters['variant']->example);
        $operation = (new DataSchemaGenerator(new DocumentationConfig([])))->pathItem([], [], new OutputEndpointData($endpoint->toArray()));
        $this->assertInstanceOf(\stdClass::class, $operation['parameters'][0]['schema']['not']);
        $this->assertArrayNotHasKey('example', $operation['parameters'][0]);
    }
}
