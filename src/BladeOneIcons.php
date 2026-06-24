<?php

declare(strict_types=1);

namespace Primetecsol\BladeOneIcons;

use eftec\bladeone\BladeOne;

final class BladeOneIcons
{
    /** @param array<string, mixed> $defaultAttributes */
    public static function createRegistry(array $defaultAttributes = []): IconRegistry
    {
        $icons = new IconRegistry($defaultAttributes);

        return self::registerBundledPackages($icons);
    }

    public static function register(BladeOne $blade, ?IconRegistry $icons = null): IconRegistry
    {
        $icons ??= self::createRegistry();

        $blade->directiveRT('icon', static function (...$arguments) use ($icons): void {
            if ($arguments === []) {
                return;
            }

            $name = $arguments[0] ?? null;
            if (!is_string($name) || $name === '') {
                return;
            }

            $attributes = $arguments[1] ?? [];
            if (!is_array($attributes)) {
                $attributes = [];
            }

            echo $icons->render($name, $attributes);
        });

        return $icons;
    }

    /** @param array<string, array<string, mixed>> $packageAttributes */
    public static function registerBundledPackages(IconRegistry $icons, array $packageAttributes = []): IconRegistry
    {
        foreach (self::discoverPackageResources() as $prefix => $directory) {
            $icons->addPackage($prefix, $directory, $packageAttributes[$prefix] ?? []);
        }

        return $icons;
    }

    /**
     * @return array<string, string>
     */
    private static function discoverPackageResources(): array
    {
        $packages = [];

        foreach (self::discoverLocalPackageResources() as $prefix => $directory) {
            $packages[$prefix] = $directory;
        }

        foreach (self::discoverInstalledPackageResources() as $prefix => $directory) {
            $packages[$prefix] ??= $directory;
        }

        return $packages;
    }

    /**
     * @return array<string, string>
     */
    private static function discoverLocalPackageResources(): array
    {
        $packages = [];
        $base = self::packagesPath();

        if (!is_dir($base)) {
            return $packages;
        }

        $directories = glob(str_replace('\\', '/', $base) . '/*/resources', GLOB_ONLYDIR) ?: [];

        foreach ($directories as $directory) {
            $packages[basename(dirname($directory))] = $directory;
        }

        return $packages;
    }

    /**
     * @return array<string, string>
     */
    private static function discoverInstalledPackageResources(): array
    {
        $packages = [];

        if (!class_exists(\Composer\InstalledVersions::class)) {
            return $packages;
        }

        foreach (\Composer\InstalledVersions::getInstalledPackages() as $packageName) {
            if ($packageName === 'primetecsol/blade-one-icons' || !str_starts_with($packageName, 'primetecsol/')) {
                continue;
            }

            $installPath = \Composer\InstalledVersions::getInstallPath($packageName);
            if ($installPath === null) {
                continue;
            }

            $resources = rtrim($installPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'resources';
            if (!is_dir($resources)) {
                continue;
            }

            $packages[self::packagePrefixFromName($packageName)] = $resources;
        }

        return $packages;
    }

    private static function packagePrefixFromName(string $packageName): string
    {
        $prefix = substr($packageName, (int) strrpos($packageName, '/') + 1);

        return $prefix === false ? $packageName : $prefix;
    }

    public static function resourcesPath(?string $path = null): string
    {
        $packages = self::packagesPath();

        if ($path === null || $path === '') {
            return $packages;
        }

        return $packages . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path) . DIRECTORY_SEPARATOR . 'resources';
    }

    private static function packagesPath(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'packages';
    }
}
