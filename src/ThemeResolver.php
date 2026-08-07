<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use InvalidArgumentException;

/**
 * Turns a theme name and a font name into the configuration mermaid-cli is
 * handed. Pure transformation: no filesystem, no renderer, so the whole
 * resolution is unit-testable without mermaid-cli installed.
 */
final class ThemeResolver
{
    public const string DEFAULT_THEME = 'light';

    public const string DEFAULT_FONT = 'mono';

    /**
     * Font stacks an export can be drawn in. SVG carries the whole stack and
     * the viewer falls through it; PNG rasterizes with whatever the rendering
     * machine has, so the later entries matter there.
     *
     * @var array<string, string>
     */
    public const array FONTS = [
        'mono' => "'JetBrains Mono', 'Fira Code', 'SF Mono', Consolas, monospace",
        'sans' => "Inter, 'Segoe UI', system-ui, sans-serif",
        'default' => '"trebuchet ms", verdana, arial, sans-serif',
    ];

    /**
     * The built-in presets. A user preset of the same name replaces one
     * outright rather than merging into it.
     *
     * @var array<string, array{font: string, themeVariables: array<string, string>}>
     */
    public const array BUILT_IN = [
        'light' => [
            'font' => 'mono',
            'themeVariables' => [
                'background' => '#ffffff',
                'mainBkg' => '#ffffff',
                'primaryColor' => '#ffffff',
                'primaryBorderColor' => '#d0d7de',
                'primaryTextColor' => '#1f2328',
                'secondaryColor' => '#f6f8fa',
                'tertiaryColor' => '#f6f8fa',
                'lineColor' => '#57606a',
                'textColor' => '#1f2328',
                'attributeBackgroundColorOdd' => '#ffffff',
                'attributeBackgroundColorEven' => '#f6f8fa',
            ],
        ],
        // The Dracula palette: background #282a36, foreground #f8f8f2,
        // current line #44475a, comment #6272a4, purple #bd93f9, pink #ff79c6.
        'dracula' => [
            'font' => 'mono',
            'themeVariables' => [
                'background' => '#282a36',
                'mainBkg' => '#44475a',
                'primaryColor' => '#44475a',
                'primaryBorderColor' => '#bd93f9',
                'primaryTextColor' => '#f8f8f2',
                'secondaryColor' => '#6272a4',
                'tertiaryColor' => '#282a36',
                'lineColor' => '#ff79c6',
                'textColor' => '#f8f8f2',
                'nodeBorder' => '#bd93f9',
                'attributeBackgroundColorOdd' => '#44475a',
                'attributeBackgroundColorEven' => '#282a36',
            ],
        ],
    ];

    /**
     * User presets and built-ins go through the same path, so a user preset
     * named "light" simply is the light theme from then on.
     *
     * @param  array<string, ThemePreset>  $presets
     */
    public function resolve(array $presets, string $theme, ?string $font = null): ThemePreset
    {
        $resolved = $presets[$theme] ?? $this->builtIn($theme);

        if ($resolved === null) {
            throw new InvalidArgumentException(sprintf(
                'Unknown theme [%s]. Available themes: %s.',
                $theme,
                implode(', ', $this->themeNames($presets)),
            ));
        }

        return $font === null ? $resolved : $resolved->withFont($font);
    }

    /**
     * @param  array<string, ThemePreset>  $presets
     * @return list<string>
     */
    private function themeNames(array $presets): array
    {
        $names = array_values(array_unique(array_merge(
            array_keys(self::BUILT_IN),
            array_keys($presets),
        )));
        sort($names);

        return $names;
    }

    private function builtIn(string $theme): ?ThemePreset
    {
        $definition = self::BUILT_IN[$theme] ?? null;

        return $definition === null
            ? null
            : new ThemePreset($theme, $definition['themeVariables'], $definition['font']);
    }
}
