<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model\Theme;

use Del001\AdminUiColorSwap\Model\Color;

/** Resolves a snapshot of default-scope config; no persistence or request state. */
final class Resolver
{
    /**
     * @param array<string, mixed> $config
     * @return array{preset: string, source: string, admin: array<string, string>, login: array<string, string>}
     */
    public function resolve(array $config): array
    {
        $requested = $config[Catalog::PRESET_PATH] ?? null;
        $legacy = $requested === null || $requested === '' || $requested === Catalog::LEGACY;
        $source = 'preset';
        $preset = 'native';
        $admin = [];

        if ($legacy) {
            $source = 'legacy';
            if ($this->enabled($config[Catalog::LEGACY_FLAGS[0]] ?? null)) {
                $source = 'legacy_custom';
                foreach (Catalog::LEGACY_COLORS as $path => [$fallback, $tokens]) {
                    $color = Color::normalize($config[$path] ?? null);
                    foreach ($tokens as $token) {
                        $admin[$token] = $color !== '' ? $color : $fallback;
                    }
                }
            } elseif ($this->enabled($config[Catalog::LEGACY_FLAGS[1]] ?? null)) {
                $selection = $config[Catalog::LEGACY_FLAGS[2]] ?? null;
                if (in_array($selection, ['red', 'blue', 'orange', 'green'], true)) {
                    $preset = $selection;
                    $admin = Catalog::palette($preset, true);
                }
            }
        } elseif (is_string($requested) && in_array($requested, Catalog::PRESETS, true)) {
            $preset = $requested;
            $admin = Catalog::palette($preset);
        } else {
            // A corrupt explicit preset never selects an asset or arbitrary CSS.
            $source = 'invalid_preset';
        }

        return [
            'preset' => $preset,
            'source' => $source,
            'admin' => $this->overrides($admin, Catalog::ADMIN, $config),
            // Explicit V2 palette defaults, not the admin's individual overrides. Legacy stays unchanged.
            'login' => $this->overrides($source === 'preset' ? Catalog::loginPalette($preset) : [], Catalog::LOGIN, $config),
        ];
    }

    private function enabled($value): bool
    {
        return $value === '1' || $value === 1 || $value === true;
    }

    private function overrides(array $palette, array $paths, array $config): array
    {
        foreach ($paths as $token => $path) {
            $color = Color::normalize($config[$path] ?? null);
            if ($color !== '') {
                $palette[$token] = $color;
            }
        }
        return $palette;
    }
}
