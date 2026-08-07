<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use InvalidArgumentException;

/**
 * A named look for an exported diagram: a Mermaid themeVariables map and the
 * font stack it is drawn in. Presets never touch the emitted Mermaid source,
 * so committed Markdown stays theme-neutral and hosted renderers keep
 * auto-theming it.
 */
final readonly class ThemePreset
{
    /** @param array<string, string> $themeVariables */
    public function __construct(
        public string $name,
        public array $themeVariables,
        public string $font = ThemeResolver::DEFAULT_FONT,
    ) {
        if (! array_key_exists($font, ThemeResolver::FONTS)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown font [%s]. Available fonts: %s.',
                $font,
                implode(', ', array_keys(ThemeResolver::FONTS)),
            ));
        }
    }

    /**
     * The configuration mermaid-cli is handed. "base" is the only Mermaid
     * theme that honours a full themeVariables map.
     *
     * @return array{theme: string, themeVariables: array<string, string>}
     */
    public function mermaidConfig(): array
    {
        return [
            'theme' => 'base',
            'themeVariables' => array_merge($this->themeVariables, [
                'fontFamily' => ThemeResolver::FONTS[$this->font],
            ]),
        ];
    }

    /**
     * The canvas colour behind the diagram, which a PNG rasterizes into. Null
     * when the preset names none, so the renderer keeps its own default rather
     * than being forced onto a white page a dark preset never asked for.
     */
    public function backgroundColor(): ?string
    {
        return $this->themeVariables['background']
            ?? $this->themeVariables['mainBkg']
            ?? null;
    }

    public function withFont(string $font): self
    {
        return new self($this->name, $this->themeVariables, $font);
    }
}
