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
 * `beam.docs.lint` — the authoring-lint policy.
 */
class LintConfig extends Data
{
    /**
     * @param  array<string, string>  $forbidden
     */
    public function __construct(
        #[Title('Forbidden tokens'), Description('Literal authoring-tool tokens checked in stored bodies and declared source files, each mapped to its severity (fail or warn). Ships with XDEBUG_MODE => fail and the two Herd invocations => warn.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        #[MapValues('string')]
        public array $forbidden,
    ) {}
}
