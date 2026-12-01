<?php

namespace Splicewire\Beam\Docs\Tests\Scribe;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route;
use Knuckles\Camel\Extraction\ExtractedEndpointData;
use Knuckles\Scribe\Tools\DocumentationConfig;
use Splicewire\Beam\Docs\Tests\TestCase;
use Splicewire\Beam\Http\Particle\ParticleController;
use Splicewire\Beam\Particle\ParticleResource;
use Splicewire\Beam\Particle\ParticleResourceRegistry;
use Splicewire\Beam\Scribe\Strategies\GroupStrategy;
use Splicewire\Beam\Surface\ApiGroup;
use Splicewire\Beam\Surface\GroupRegistry;

class GroupStrategyTest extends TestCase
{
    private function endpoint(string $uri, string $docblockGroup, ?string $resourceKey = null): ExtractedEndpointData
    {
        $route = new Route(['GET'], $uri, [
            'uses' => ParticleController::class.'@index',
            'controller' => ParticleController::class.'@index',
        ]);

        if ($resourceKey !== null) {
            $route->defaults[ParticleController::RESOURCE] = $resourceKey;
        }

        $endpoint = ExtractedEndpointData::fromRoute($route);
        $endpoint->metadata->groupName = $docblockGroup;

        return $endpoint;
    }

    private function registryWithTower(bool $matchUri): GroupRegistry
    {
        $registry = new GroupRegistry;
        $registry->registerGroups(new ApiGroup(
            key: 'tower',
            name: 'Tower',
            description: 'Tower API operations.',
        ));

        if ($matchUri) {
            $registry->matchUri('api/v1/tower/*', 'tower');
        }

        $this->app->instance(GroupRegistry::class, $registry);

        return $registry;
    }

    public function test_explicit_group_beats_a_declared_key_guessed_from_the_uri(): void
    {
        $this->registryWithTower(matchUri: false);

        $result = (new GroupStrategy(new DocumentationConfig([])))(
            $this->endpoint('api/v1/tower/tenants', 'TenantBroker'),
        );

        $this->assertNull($result);
    }

    public function test_explicit_group_beats_a_rung_four_guess_after_an_unregistered_package_group_misses(): void
    {
        $resources = new ParticleResourceRegistry;
        $resources->register(new ParticleResource(
            key: 'tower-resource',
            backing: Model::class,
            group: 'package-default',
        ));

        $registry = new GroupRegistry($resources);
        $registry->registerGroups(new ApiGroup(
            key: 'tower',
            name: 'Tower',
            description: 'Tower API operations.',
        ));
        $this->app->instance(GroupRegistry::class, $registry);

        $result = (new GroupStrategy(new DocumentationConfig([])))(
            $this->endpoint('api/v1/tower/tenants', 'TenantBroker', 'tower-resource'),
        );

        $this->assertNull($result);
    }

    public function test_an_explicit_group_does_not_override_a_rung_three_uri_match(): void
    {
        $this->registryWithTower(matchUri: true);

        $result = (new GroupStrategy(new DocumentationConfig([])))(
            $this->endpoint('api/v1/tower/tenants', 'TenantBroker'),
        );

        $this->assertSame([
            'groupName' => 'Tower',
            'groupDescription' => 'Tower API operations.',
        ], $result);
    }
}
