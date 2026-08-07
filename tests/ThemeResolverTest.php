<?php

declare(strict_types=1);

use Byrcsc\Cartographer\ThemePreset;
use Byrcsc\Cartographer\ThemeResolver;

it('defaults to light drawn in the mono stack', function (): void {
    $preset = (new ThemeResolver)->resolve([], ThemeResolver::DEFAULT_THEME);

    expect(ThemeResolver::DEFAULT_THEME)->toBe('light')
        ->and($preset->name)->toBe('light')
        ->and($preset->font)->toBe('mono')
        ->and($preset->themeVariables['background'])->toBe('#ffffff');
});

it('carries the dracula palette', function (): void {
    $preset = (new ThemeResolver)->resolve([], 'dracula');

    expect($preset->themeVariables['background'])->toBe('#282a36')
        ->and($preset->themeVariables['textColor'])->toBe('#f8f8f2')
        ->and($preset->themeVariables['primaryBorderColor'])->toBe('#bd93f9')
        ->and($preset->themeVariables['lineColor'])->toBe('#ff79c6');
});

it('matches the generated renderer config for :theme in the :font stack', function (string $theme, string $font): void {
    $config = (new ThemeResolver)->resolve([], $theme, $font)->mermaidConfig();

    expect(json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))->toMatchSnapshot();
})->with([
    'light mono' => ['light', 'mono'],
    'light sans' => ['light', 'sans'],
    'light default' => ['light', 'default'],
    'dracula mono' => ['dracula', 'mono'],
    'dracula sans' => ['dracula', 'sans'],
    'dracula default' => ['dracula', 'default'],
]);

it('renders through the base theme so the variables are honoured', function (): void {
    $config = (new ThemeResolver)->resolve([], 'dracula')->mermaidConfig();

    expect($config['theme'])->toBe('base')
        ->and($config['themeVariables']['fontFamily'])->toBe(ThemeResolver::FONTS['mono']);
});

it('applies each font stack through fontFamily', function (string $font, string $first): void {
    $config = (new ThemeResolver)->resolve([], 'light', $font)->mermaidConfig();

    expect($config['themeVariables']['fontFamily'])->toBe(ThemeResolver::FONTS[$font])
        ->and(str_starts_with($config['themeVariables']['fontFamily'], $first))->toBeTrue();
})->with([
    'mono' => ['mono', "'JetBrains Mono'"],
    'sans' => ['sans', 'Inter'],
    'default' => ['default', '"trebuchet ms"'],
]);

it('resolves a user preset by name', function (): void {
    $mine = new ThemePreset('midnight', ['background' => '#11131a'], 'sans');

    $preset = (new ThemeResolver)->resolve(['midnight' => $mine], 'midnight');

    expect($preset)->toBe($mine)
        ->and($preset->mermaidConfig()['themeVariables'])
        ->toBe(['background' => '#11131a', 'fontFamily' => ThemeResolver::FONTS['sans']]);
});

it('lets a user preset replace a built-in name', function (): void {
    $preset = (new ThemeResolver)->resolve(
        ['dracula' => new ThemePreset('dracula', ['background' => '#000000'], 'mono')],
        'dracula',
    );

    expect($preset->themeVariables)->toBe(['background' => '#000000']);
});

it('overrides the preset font without touching its colours', function (): void {
    $preset = (new ThemeResolver)->resolve([], 'dracula', 'sans');

    expect($preset->font)->toBe('sans')
        ->and($preset->themeVariables)->toBe(ThemeResolver::BUILT_IN['dracula']['themeVariables']);
});

it('fails an unknown theme listing what is available', function (): void {
    expect(fn () => (new ThemeResolver)->resolve(
        ['midnight' => new ThemePreset('midnight', [], 'mono')],
        'solarized',
    ))->toThrow(
        InvalidArgumentException::class,
        'Unknown theme [solarized]. Available themes: dracula, light, midnight.',
    );
});

it('fails an unknown font listing what is available', function (): void {
    expect(fn () => (new ThemeResolver)->resolve([], 'light', 'comic'))
        ->toThrow(InvalidArgumentException::class, 'Unknown font [comic]. Available fonts: mono, sans, default.');
});

it('reports the canvas colour a png rasterizes against', function (): void {
    $resolver = new ThemeResolver;

    expect($resolver->resolve([], 'dracula')->backgroundColor())->toBe('#282a36')
        ->and($resolver->resolve([], 'light')->backgroundColor())->toBe('#ffffff')
        ->and((new ThemePreset('boxes', ['mainBkg' => '#101010']))->backgroundColor())->toBe('#101010')
        ->and((new ThemePreset('bare', []))->backgroundColor())->toBeNull();
});

it('defaults a preset built by hand to the mono stack', function (): void {
    expect((new ThemePreset('bare', []))->font)->toBe(ThemeResolver::DEFAULT_FONT)
        ->and(ThemeResolver::DEFAULT_FONT)->toBe('mono');
});

it('refuses a preset built with an unknown font', function (): void {
    expect(fn () => new ThemePreset('bare', [], 'comic'))
        ->toThrow(InvalidArgumentException::class, 'Unknown font [comic]. Available fonts: mono, sans, default.');
});
