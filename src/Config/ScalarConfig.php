<?php

namespace Splicewire\Beam\Docs\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.docs.scalar` — the Scalar API reference reader. `token` is a secret (SCALAR_API_KEY).
 */
class ScalarConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Whether the Scalar reader is served. Defaults to off.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public bool $enabled,

        #[Title('Namespace'), Description('The Scalar registry namespace this host publishes under. Null leaves it unset.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $namespace,

        #[Title('Slug'), Description('The Scalar registry slug for this host\'s reference. Null leaves it unset.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $slug,

        #[Title('Registry token'), Description('The Scalar registry API key, read from SCALAR_API_KEY. Secret: the config editor masks it and never echoes it back. Null leaves publishing unauthenticated.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy, secret: true)]
        public ?string $token,

        #[Title('Executable'), Description('Path to the Scalar CLI executable. Defaults to the project-local node_modules binary.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $executable,

        #[Title('Queue'), Description('The queue the Scalar publish job runs on. Defaults to default.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $queue,

        #[Title('Process timeout'), Description('Seconds the Scalar CLI process may run before it is killed. Defaults to 30.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public int $process_timeout,

        #[Title('Show link'), Description('Whether a link to the Scalar reference is shown in the docs UI. Defaults to off.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public bool $show_link,
    ) {}
}
