<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Theme;

use Del001\AdminUiColorSwap\Model\Color;

/** Read-only preview contract. The same resolver supplies the legacy and preset bases. */
final class PreviewConfig
{
    public static function build(array $config): array
    {
        $resolver = new Resolver();
        $legacy = array_intersect_key($config, array_flip(array_merge(
            Catalog::LEGACY_FLAGS,
            array_keys(Catalog::LEGACY_COLORS)
        )));
        $bases = [];
        $loginBases = [];
        foreach (array_merge([Catalog::LEGACY], Catalog::PRESETS) as $preset) {
            $legacy[Catalog::PRESET_PATH] = $preset;
            $resolved = $resolver->resolve($legacy);
            $bases[$preset] = $resolved['admin'];
            $loginBases[$preset] = $resolved['login'];
        }
        $saved = [];
        foreach (array_merge(Catalog::ADMIN, Catalog::LOGIN) as $path) {
            $saved[$path] = Color::normalize($config[$path] ?? null);
        }
        $preset = $config[Catalog::PRESET_PATH] ?? Catalog::LEGACY;
        if ($preset === '') {
            $preset = Catalog::LEGACY;
        }
        return [
            'bases' => $bases,
            'loginBases' => $loginBases,
            'presetGroups' => Catalog::presetGroups(),
            'adminPaths' => Catalog::ADMIN,
            'loginPaths' => Catalog::LOGIN,
            'presetPath' => Catalog::PRESET_PATH,
            'preset' => is_string($preset) && array_key_exists($preset, $bases) ? $preset : 'native',
            'saved' => $saved,
        ];
    }
}
