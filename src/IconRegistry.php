<?php

declare(strict_types=1);

namespace Primetecsol\BladeOneIcons;

final class IconRegistry
{
    /** @var array<string, array{path: string, attributes: array<string, mixed>}> */
    private array $packages = [];

    /** @var array<string, string> */
    private array $svg = [];

    /** @param array<string, mixed> $defaultAttributes */
    public function __construct(private array $defaultAttributes = [])
    {
    }

    /** @param array<string, mixed> $defaultAttributes */
    public function addPackage(string $prefix, string $path, array $defaultAttributes = []): self
    {
        $this->assertPrefix($prefix);

        $realPath = realpath($path);
        if ($realPath === false || !is_dir($realPath)) {
            throw new IconNotFoundException(sprintf('Icon package path "%s" does not exist.', $path));
        }

        $this->packages[$prefix] = [
            'path' => rtrim($realPath, DIRECTORY_SEPARATOR),
            'attributes' => $defaultAttributes,
        ];

        return $this;
    }

    public function addSvg(string $name, string $svg): self
    {
        $this->parseName($name);
        $this->svg[$name] = $svg;

        return $this;
    }

    /** @param array<string, mixed> $attributes */
    public function render(string $name, array $attributes = []): string
    {
        [$prefix] = $this->parseName($name);

        $svg = $this->svg[$name] ?? $this->loadSvg($name);
        $attributes = $this->mergeAttributes(
            $this->defaultAttributes,
            $this->packages[$prefix]['attributes'] ?? [],
            $attributes,
        );

        return $this->applyAttributes($svg, $attributes);
    }

    private function loadSvg(string $name): string
    {
        [$prefix, $icon] = $this->parseName($name);

        if (!isset($this->packages[$prefix])) {
            throw new IconNotFoundException(sprintf('Icon package "%s" is not registered.', $prefix));
        }

        $path = $this->packages[$prefix]['path'] . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $icon) . '.svg';
        $realPath = realpath($path);
        $packagePath = $this->packages[$prefix]['path'];

        if ($realPath === false || !is_file($realPath) || !$this->isInsidePath($realPath, $packagePath)) {
            throw new IconNotFoundException(sprintf('Icon "%s" was not found.', $name));
        }

        $svg = file_get_contents($realPath);
        if ($svg === false) {
            throw new IconNotFoundException(sprintf('Icon "%s" could not be read.', $name));
        }

        return $svg;
    }

    /** @return array{0: string, 1: string} */
    private function parseName(string $name): array
    {
        if (!preg_match('/\A([A-Za-z0-9_-]+):([A-Za-z0-9_.\/-]+)\z/', $name, $matches)) {
            throw new InvalidIconNameException(sprintf('Icon name "%s" must use the format "package:icon-name".', $name));
        }

        $icon = $matches[2];
        if (str_contains($icon, '..') || str_starts_with($icon, '/') || str_ends_with($icon, '/')) {
            throw new InvalidIconNameException(sprintf('Icon name "%s" contains an invalid path segment.', $name));
        }

        return [$matches[1], $icon];
    }

    private function assertPrefix(string $prefix): void
    {
        if (!preg_match('/\A[A-Za-z0-9_-]+\z/', $prefix)) {
            throw new InvalidIconNameException(sprintf('Icon package prefix "%s" is invalid.', $prefix));
        }
    }

    /** @param array<string, mixed> ...$attributeSets */
    private function mergeAttributes(array ...$attributeSets): array
    {
        $merged = [];

        foreach ($attributeSets as $attributes) {
            foreach ($attributes as $name => $value) {
                if ($value === null || $value === false) {
                    unset($merged[$name]);
                    continue;
                }

                if ($name === 'class' && isset($merged['class'])) {
                    $merged['class'] = trim((string) $merged['class'] . ' ' . (string) $value);
                    continue;
                }

                $merged[$name] = $value;
            }
        }

        return $merged;
    }

    /** @param array<string, mixed> $attributes */
    private function applyAttributes(string $svg, array $attributes): string
    {
        if ($attributes === []) {
            return $svg;
        }

        $updated = preg_replace_callback('/<svg\b([^>]*)>/i', function (array $matches) use ($attributes): string {
            $rootAttributes = $matches[1];
            $attributes = $this->mergeRootClass($rootAttributes, $attributes);

            foreach (array_keys($attributes) as $name) {
                $quotedName = preg_quote((string) $name, '/');
                $rootAttributes = preg_replace('/\s+' . $quotedName . '\s*=\s*(["\']).*?\1/i', '', $rootAttributes) ?? $rootAttributes;
                $rootAttributes = preg_replace('/\s+' . $quotedName . '\s*=\s*[^\s>]+/i', '', $rootAttributes) ?? $rootAttributes;
                $rootAttributes = preg_replace('/\s+' . $quotedName . '(?=\s|$)/i', '', $rootAttributes) ?? $rootAttributes;
            }

            $attributeString = $this->stringifyAttributes($attributes);

            return '<svg' . rtrim($rootAttributes) . ' ' . $attributeString . '>';
        }, $svg, 1);

        if ($updated === null || $updated === $svg) {
            throw new IconNotFoundException('Icon content must contain an SVG root element.');
        }

        return $updated;
    }

    /** @param array<string, mixed> $attributes */
    private function mergeRootClass(string $rootAttributes, array $attributes): array
    {
        if (!isset($attributes['class'])) {
            return $attributes;
        }

        if (preg_match('/\sclass\s*=\s*(["\'])(.*?)\1/i', $rootAttributes, $matches)) {
            $attributes['class'] = trim($matches[2] . ' ' . (string) $attributes['class']);
        }

        return $attributes;
    }

    /** @param array<string, mixed> $attributes */
    private function stringifyAttributes(array $attributes): string
    {
        $html = [];

        foreach ($attributes as $name => $value) {
            if (!preg_match('/\A[A-Za-z_:][A-Za-z0-9:_.-]*\z/', (string) $name)) {
                continue;
            }

            if ($value === true) {
                $html[] = (string) $name;
                continue;
            }

            $html[] = sprintf(
                '%s="%s"',
                $name,
                htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            );
        }

        return implode(' ', $html);
    }

    private function isInsidePath(string $path, string $parent): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/') . '/';
        $parent = rtrim(str_replace('\\', '/', $parent), '/') . '/';

        return str_starts_with($path, $parent);
    }
}
