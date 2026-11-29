<?php

namespace Splicewire\Beam\Docs\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\Attributes\ConfigRoot;
use Splicewire\Beam\Config\ConfigSection;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.docs` as a Config Section (ADR-0245). Every key is Host-tier with a Deploy effect: where this host mounts its
 * documentation, whether it is enabled and to whom it is visible, the content roots it declares, the registry
 * documentation spine, the authoring-lint tokens, the OpenAPI and PHP API reference subjects, and the Scalar reader.
 * These are all deploy decisions a host makes once. `scalar.token` is the one secret — a Scalar registry API key read
 * from SCALAR_API_KEY, declared `secret` so the config editor masks it and never echoes it back.
 */
#[ConfigRoot(root: 'beam.docs', title: 'Documentation', description: 'Where this host mounts its documentation, who may read it, the content roots and registry spine it declares, the authoring-lint tokens, and the OpenAPI, PHP API and Scalar reference surfaces.')]
class BeamDocsSection extends ConfigSection
{
    /**
     * @param  list<string>  $reader_tokens
     * @param  list<array<string, mixed>>  $sources
     */
    public function __construct(
        #[Title('API root'), Description('The public path this host mounts the docs API under. Defaults to beam/docs.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $api_root,

        #[Title('Legacy root'), Description('A retained old docs exposure path, kept until the owner-review ticket retires it.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $legacy_root,

        #[Title('Legacy OpenAPI root'), Description('A retained old OpenAPI exposure path, kept until the owner-review ticket retires it.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $legacy_openapi_root,

        #[Title('Enabled'), Description('Whether this host serves documentation at all. False mounts nothing.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public bool $enabled,

        #[Title('Visibility'), Description('Who may read the served documentation: public, or a gated audience. Also the default audience the PHP API reference derives when its own audience is unset.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $visibility,

        #[Title('Reader tokens'), Description('Access requirements the host\'s entry gate checks for gated documentation. Defaults to `auth` (any authenticated actor).')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public array $reader_tokens,

        #[Title('Seed'), Description('Whether the seed chain materializes the declared content roots into docs entry rows on install. False leaves the roots undisturbed.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public bool $seed,

        #[Title('Segment'), Description('The URL segment the docs tree hangs from. Defaults to /docs.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $segment,

        #[Title('Root slug'), Description('The slug of the docs tree root. Defaults to docs.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public string $root_slug,

        #[Title('Root namespace'), Description('An optional namespace prefix the docs tree root mounts under. Null mounts at the bare root.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ?string $root_namespace,

        #[Title('Content roots'), Description('The content roots this host declares as docs. Each entry is a scanned directory: a path (the scan root), the public path or entry id top-level files hang from, a fallback UxType, the docs product it belongs to, and a list of ignore globs. Ships empty; the unregistered-docs doctor fails on a file under a declared root that has no row.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public array $sources,

        #[Title('Registries'), Description('The registry documentation spine: the committed product catalog, the product the generic registry source rows mount under, extra packages for the catalog command, and the registry nav section.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public RegistriesConfig $registries,

        #[Title('Lint'), Description('The authoring-lint policy: literal tool tokens forbidden in stored bodies and declared source files, each mapped to its severity.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public LintConfig $lint,

        #[Title('OpenAPI'), Description('The OpenAPI reference: what this root documents (its own routes or a named product), the artifact spec path, and optional middleware.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public OpenApiConfig $openapi,

        #[Title('PHP API reference'), Description('The build-time PHP API extract: the packages to document, where the artifact is written, the audience that decides which symbols appear, and what counts as a reference in a docblock.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public PhpApiConfig $php_api,

        #[Title('Scalar'), Description('The Scalar API reference reader: whether it is enabled, its namespace, slug and registry token, the executable, queue, process timeout and whether a link is shown.')]
        #[ConfigKey(ceiling: ConfigTier::Host, effect: ConfigEffect::Deploy)]
        public ScalarConfig $scalar,
    ) {}
}
