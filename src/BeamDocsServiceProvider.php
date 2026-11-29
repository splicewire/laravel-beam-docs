<?php

namespace Splicewire\Beam\Docs;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Rushing\Popcorn\Registries\ScopesRegistrant;
use Rushing\Surgeon\Operation\SuggestsOperations;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Splicewire\Beam\Config\ConfigSectionRegistry;
use Splicewire\Beam\Docs\Config\BeamDocsSection;
use Splicewire\Beam\Docs\Console\ExportFrontendContractsCommand;
use Splicewire\Beam\Docs\Console\GenerateOpenApiCommand;
use Splicewire\Beam\Docs\Console\PublishScalarCommand;
use Splicewire\Beam\Docs\Publishing\Validation\ReleaseVersion;
use Splicewire\Beam\Doctor\BeamDoctorManifest;
use Splicewire\Beam\Doctor\ScribeOutputContractAudit;
use Splicewire\Beam\Install\BeamInstallManifest;
use Splicewire\Beam\OpenApi\ConfiguredArtifactSpecSource;
use Splicewire\Beam\OpenApi\OpenApiSpecSource;
use Splicewire\Beam\Scribe\FrameEndpointUrl;
use Splicewire\Beam\Surface\OpenApiSpecCorroborator;
use Splicewire\Beam\Surface\RuntimeCorroborator;
use Splicewire\Beam\Surgeon\SdkNameConventionAudit;

class BeamDocsServiceProvider extends PackageServiceProvider
{
    use ScopesRegistrant;

    /** Every registry write in register()/boot() that names no `$by` records this package. */
    protected function registrant(): string
    {
        return 'splicewire/laravel-beam-docs';
    }

    public function configurePackage(Package $package): void
    {
        $package->name('laravel-beam-docs')->hasConfigFile('beam/docs')
            ->hasMigrations(['create_beam_docs_publications_table', 'shared/adopt_docs_entry_requirement']);
    }

    public function packageRegistered(): void
    {
        // mergeConfigFrom is shallow: a host `php_api` key replaces the whole block, so a host that lists only `packages`
        // would lose the shipped `references` and a public artifact would keep its citations. Fill only the php_api keys
        // the host did not set; a key it did set (a custom or an empty references list included) is kept as given.
        config(['beam.docs.php_api' => array_replace(
            (require dirname(__DIR__).'/config/beam/docs.php')['php_api'],
            (array) config('beam.docs.php_api', []),
        )]);

        config(['data-schemas.validation_mapping' => [
            ReleaseVersion::class => ReleaseVersion::class.'::jsonSchema',
            ...(array) config('data-schemas.validation_mapping', []),
        ]]);

        // Run before any provider boots: Scribe mounts its routes during boot, so suppressing them
        // afterwards would leave an unguarded documentation door beside our visibility policy.
        $this->app->booting(function (): void {
            if (! config('scribe')) {
                config(['scribe' => require dirname(__DIR__).'/stubs/scribe/scribe.php']);
            }

            config(['scribe.laravel.add_routes' => false]);
        });

        $this->app->bind(OpenApiSpecSource::class, ConfiguredArtifactSpecSource::class);
        $this->app->bind(OpenApiSpecCorroborator::class, fn ($app) => new OpenApiSpecCorroborator(
            $app->make(RuntimeCorroborator::class),
        ));
        $this->app->bind(SdkNameConventionAudit::class, fn () => SdkNameConventionAudit::forClientPackage());
        $this->app->register(DocsUxServiceProvider::class);

        // The `beam.docs` Config Section (ADR-0245): declares this package's config vocabulary to beam-core's registry,
        // so the host config editor knows every key, its ceiling and effect, and can schema-check a host's overrides.
        // callAfterResolving fires only once beam binds the registry, so this package's own beam-less test harness never
        // triggers it — the declaration is guarded for free.
        $this->callAfterResolving(
            ConfigSectionRegistry::class,
            fn (ConfigSectionRegistry $registry) => $registry->section(
                BeamDocsSection::class,
                owner: 'splicewire/laravel-beam-docs',
                packageFile: dirname(__DIR__).'/config/beam/docs.php',
            ),
        );
    }

    public function packageBooted(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function ($handler): void {
            $handler->renderable(Localization\DocsResponses::render(...));
        });

        FrameEndpointUrl::register();

        $this->publishes([
            dirname(__DIR__).'/stubs/scribe/scribe.php' => config_path('scribe.php'),
        ], 'beam-scribe');

        $this->commands([GenerateOpenApiCommand::class, PublishScalarCommand::class, ExportFrontendContractsCommand::class, Console\ProvenanceBackfillCommand::class, Console\ProvenanceHistoryCommand::class, Console\ProvenanceMoveCommand::class, Console\RegistryCatalogCommand::class, Console\RegistryScaffoldCommand::class, Console\DocsReconcileCommand::class, Console\GeneratePhpApiCommand::class]);

        $this->app->make(BeamInstallManifest::class)->register(
            package: 'splicewire/laravel-beam-docs',
            publishTags: ['beam-docs-config', 'beam-docs-migrations', 'beam-scribe'],
            migrates: true,
            // After beam-ux (100), whose `beam_ux_entries.requirements` the shared adopt migration
            // writes, and BEFORE tower (200): tower installs after every beam-* package because it
            // ships the estate's cross-package ALTERs, and the host pins it as the last step.
            order: 150,
            // php-api:generate is a no-op while beam.docs.php_api.packages is empty (php-api-reference slice 1).
            commands: ['splicewire:beam:docs:generate', 'splicewire:beam:docs:php-api:generate'],
        );

        $manifest = $this->app->make(BeamDoctorManifest::class);
        $manifest->register('splicewire/laravel-beam-docs', ScribeOutputContractAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsUnregisteredAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsLinkTargetsAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsLocalEnvAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsDivergedAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsOriginMissingAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsReferenceSubjectAudit::class);
        $manifest->register('splicewire/laravel-beam-docs', Doctor\RegistryDocsCoverageAudit::class); // advisory (registry-docs ticket 04)
        $manifest->register('splicewire/laravel-beam-docs', Doctor\DocsPhpApiAudit::class); // php-api-reference slice 2
        if (interface_exists(SuggestsOperations::class)) {
            $manifest->register('splicewire/laravel-beam-docs', SdkNameConventionAudit::class);
        }

        Routing\DocsRoutes::legacyOpenApi();

        $this->loadRoutesFrom(dirname(__DIR__).'/routes/publications.php');
    }
}
