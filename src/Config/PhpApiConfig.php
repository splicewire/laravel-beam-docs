<?php

namespace Splicewire\Beam\Docs\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.docs.php_api` — the build-time PHP API reference extract (php-api-reference slice 1).
 */
class PhpApiConfig extends Data
{
    /**
     * @param  list<string>  $packages
     * @param  list<string>  $references
     */
    public function __construct(
        // A plain list of installed vendor/name packages to document (the flagship ships a list of bare names). The
        // config file's `vendor/name => path` form for a package this host does not install is still read by the
        // package, but the schema does not admit the map/mixed form yet — a known data-schemas vocabulary gap (see the
        // nomination in REPORT.txt). Empty: the generator is a no-op.
        #[Title('Packages'), Description('The installed vendor/name packages whose PHP API this host documents. Empty leaves the PHP API generator a no-op.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public array $packages,

        #[Title('Artifact'), Description('Where the generated PHP API artifact is written. Null uses storage_path(app/beam-docs/php-api).')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $artifact,

        #[Title('Audience'), Description('Which symbols the reference shows: public publishes only class-level @api symbols and strips citations; internal shows every non-private symbol and its whole comment. @internal is excluded under both. Null: public when visibility is public, else internal.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $audience,

        #[Title('Reference patterns'), Description('The regular expressions that recognize a reference (a ticket, ADR, ruling or map slug) in a docblock paragraph, used to strip or withhold cited text from the public reference.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public array $references,
    ) {}
}
