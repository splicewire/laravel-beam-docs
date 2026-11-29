<?php

namespace Splicewire\Beam\Docs\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.docs.openapi` — the OpenAPI reference (docs-walkthrough DM7, DOC-12).
 */
class OpenApiConfig extends Data
{
    public function __construct(
        #[Title('Subject'), Description('What this root\'s API reference documents: self, this host\'s own routes (the starter default), or product:vendor/name. A product subject publishes no reference surface until the artifact below names the product\'s spec.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $subject,

        #[Title('Artifact'), Description('The OpenAPI spec artifact path. Null preserves a published beam.core.openapi setting, then derives Scribe\'s local disk path.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $artifact,

        #[Title('Middleware'), Description('Optional middleware applied to the OpenAPI reference route. Null applies none.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $middleware,
    ) {}
}
