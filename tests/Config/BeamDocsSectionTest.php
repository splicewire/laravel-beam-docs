<?php

namespace Splicewire\Beam\Docs\Tests\Config;

use Schemastud\DataSchemas\Migration\AcceptanceGate;
use Splicewire\Beam\Config\ConfigSectionCoverage;
use Splicewire\Beam\Config\ConfigSectionRegistry;
use Splicewire\Beam\Config\ConfigSectionSchema;
use Splicewire\Beam\Docs\Config\BeamDocsSection;
use Splicewire\Beam\Docs\Tests\TestCase;

/**
 * The `beam.docs` Config Section (ADR-0245): it is registered for its root, it covers every shipped key (including the
 * populated lint.forbidden map and the php_api.references list) with no generator drafts left, its schema generates and
 * the package defaults validate against it, the typed registries.packages map accepts and covers a host entry, and the
 * flagship's real php_api.packages list validates (LANE-B-2603: php_api.packages is a list of installed names).
 *
 * The package TestCase already boots the full provider stack (beam-core, data-schemas, perm-cascade, frame, beam-ux and
 * beam-docs), so these Config tests extend it directly — no separate Config harness is needed.
 */
class BeamDocsSectionTest extends TestCase
{
    public function test_the_section_is_registered_for_its_root(): void
    {
        $registered = app(ConfigSectionRegistry::class)->get('beam.docs');

        $this->assertNotNull($registered, 'beam.docs is not registered as a Config Section');
        $this->assertSame(BeamDocsSection::class, $registered->section);
        $this->assertSame('splicewire/laravel-beam-docs', $registered->owner);
        $this->assertNotNull($registered->packageFile);
        $this->assertStringEndsWith('config/beam/docs.php', $registered->packageFile);
    }

    public function test_it_covers_every_shipped_key(): void
    {
        $this->assertSame(
            [],
            ConfigSectionCoverage::uncovered(BeamDocsSection::class, config('beam.docs')),
        );
    }

    public function test_it_has_no_draft_descriptions(): void
    {
        $this->assertSame([], ConfigSectionCoverage::drafts(BeamDocsSection::class));
    }

    public function test_the_shipped_defaults_validate_against_the_schema(): void
    {
        $schema = app(ConfigSectionSchema::class)->for(BeamDocsSection::class);

        $this->assertNotEmpty($schema);
        $this->assertTrue(
            app(AcceptanceGate::class)->accepts(config('beam.docs'), $schema),
            'the shipped beam.docs defaults do not validate against the emitted section',
        );
    }

    public function test_it_accepts_and_covers_a_populated_catalog_packages_map(): void
    {
        $schema = app(ConfigSectionSchema::class)->for(BeamDocsSection::class);

        $config = config('beam.docs');
        // registries.packages is a map of vendor/name => install path (LANE-B-2603 KEY 1, Decl-MAP).
        $config['registries']['packages'] = [
            'splicewire/laravel-beam-taxonomy' => 'packages/splicewire/laravel-beam-taxonomy',
        ];

        $this->assertTrue(
            app(AcceptanceGate::class)->accepts($config, $schema),
            'a host-populated registries.packages map does not validate against the schema',
        );
        $this->assertSame(
            [],
            ConfigSectionCoverage::uncovered(BeamDocsSection::class, $config),
            'a host-populated registries.packages map reads as uncovered',
        );
    }

    public function test_it_accepts_the_flagship_php_api_package_list(): void
    {
        $schema = app(ConfigSectionSchema::class)->for(BeamDocsSection::class);

        $config = config('beam.docs');
        // php_api.packages is a list of installed vendor/name packages (LANE-B-2603 KEY 2, Decl-LIST). This is the
        // flagship host's real override (splicewire/app config/beam/docs.php on main): a pure list of bare names.
        $config['php_api']['packages'] = [
            'splicewire/laravel-beam',
            'splicewire/laravel-beam-ux',
            'splicewire/laravel-beam-docs',
            'rushing/php-popcorn',
            'schemastud/laravel-data-schemas',
        ];

        $this->assertTrue(
            app(AcceptanceGate::class)->accepts($config, $schema),
            'the flagship php_api.packages list does not validate against the schema',
        );
    }
}
