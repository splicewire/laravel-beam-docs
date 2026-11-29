<?php

namespace Splicewire\Beam\Docs\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\MapValues;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.docs.registries` — the registry documentation spine (registry-docs ticket 02).
 */
class RegistriesConfig extends Data
{
    /**
     * @param  array<string, string>|null  $packages
     */
    public function __construct(
        #[Title('Catalog'), Description('The committed product-documentation catalog file: every family registry root with its doc pointer, regenerated only by the catalog command. Relative paths resolve against the base path.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $catalog,

        #[Title('Product'), Description('The docs product the generic family registry source rows mount under.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $product,

        #[Title('Catalog packages'), Description('Extra vendor/name => install path packages for the catalog command only, merged over Composer\'s installed enumeration, so a spine host can regenerate over family packages it does not itself install. Ships empty.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        #[MapValues('string')]
        public ?array $packages,

        #[Title('Nav'), Description('The registry section of the site nav: catalog clusters plus availability, composed into the gated nav tree.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public RegistriesNavConfig $nav,
    ) {}
}
