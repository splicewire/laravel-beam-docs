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
 * `beam.docs.registries.nav` — the registry section of the site nav (registry-docs ticket 02, ruling 7).
 */
class RegistriesNavConfig extends Data
{
    /**
     * @param  array<string, list<string>>|null  $groupings
     * @param  array<string, string>|null  $place
     * @param  list<string>  $lead
     * @param  array<string, string>|null  $titles
     */
    public function __construct(
        #[Title('Groupings'), Description('A map of heading => root prefixes: groups gathered under one titled heading that is not a cluster. Ships empty.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        #[MapValues]
        public ?array $groupings,

        #[Title('Placements'), Description('A map of root => group key, for a root that sits outside its natural prefix. Ships empty.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        #[MapValues('string')]
        public ?array $place,

        #[Title('Lead sections'), Description('Public paths of projected sections copied in as the registry section\'s first children. Ships empty.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public array $lead,

        #[Title('Group titles'), Description('A map of group key => heading, for a group with no cluster page. Ships empty.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        #[MapValues('string')]
        public ?array $titles,

        #[Title('Widget'), Description('How the section is drawn: links, one link per root under its group\'s heading, or index, a single node a built client draws as a search box over a cluster tree. An older bundle draws index as a heading over cluster links only.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $widget,

        #[Title('Index title'), Description('The index node\'s title, and the heading of the served pages the catalog does not list.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $index_title,

        #[Title('Unlisted title'), Description('The heading under which pages served on this host but absent from the committed catalog are grouped.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $unlisted_title,
    ) {}
}
