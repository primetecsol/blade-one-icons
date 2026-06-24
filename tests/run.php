<?php

declare(strict_types=1);

use Primetecsol\BladeOneIcons\BladeOneIcons;
use Primetecsol\BladeOneIcons\IconNotFoundException;
use Primetecsol\BladeOneIcons\IconRegistry;
use Primetecsol\BladeOneIcons\InvalidIconNameException;
use eftec\bladeone\BladeOne;

require __DIR__ . '/../vendor/autoload.php';

$assertions = 0;

function assert_true(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;

    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assert_throws(string $className, callable $callback, string $message): void
{
    global $assertions;
    $assertions++;

    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $className) {
            return;
        }

        throw new RuntimeException($message . ' Got ' . $exception::class . '.');
    }

    throw new RuntimeException($message . ' No exception was thrown.');
}

function remove_dir(string $path): void
{
    if (!is_dir($path)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($path);
}

$icons = new IconRegistry(['class' => 'icon']);
$icons->addPackage('app', __DIR__ . '/fixtures/icons', ['class' => 'icon-default', 'aria-hidden' => 'true']);

$rendered = $icons->render('app:check', ['class' => 'text-green', 'data-name' => 'check']);
assert_true(str_contains($rendered, '<svg viewBox="0 0 20 20" class="svg-native icon icon-default text-green" aria-hidden="true" data-name="check">'), 'SVG attributes should be injected and classes should merge.');

$nested = $icons->render('app:nav/menu');
assert_true(str_contains($nested, '<svg viewBox="0 0 20 20" class="icon icon-default" aria-hidden="true">'), 'Nested icon names should resolve.');

$icons->addSvg('app:inline', '<svg><path /></svg>');
assert_true($icons->render('app:inline', ['hidden' => true]) === '<svg class="icon icon-default" aria-hidden="true" hidden><path /></svg>', 'Inline SVG icons should render.');

assert_throws(InvalidIconNameException::class, static fn () => $icons->render('app:../secret'), 'Path traversal should be rejected.');
assert_throws(IconNotFoundException::class, static fn () => $icons->render('missing:check'), 'Unknown packages should fail.');
assert_throws(IconNotFoundException::class, static fn () => $icons->render('app:missing'), 'Missing icons should fail.');

$bundled = BladeOneIcons::createRegistry(['class' => 'icon']);
$bundledOutput = $bundled->render('academicons:orcid');
assert_true(str_contains($bundledOutput, '<svg'), 'Bundled icon sets should render an SVG root.');
assert_true(str_contains($bundledOutput, 'viewBox="0 0 512 512"'), 'Bundled icon sets should register from package resources.');
assert_true(str_contains($bundledOutput, 'class="icon"'), 'Bundled icon sets should inherit default attributes.');
assert_true(str_contains($bundled->render('ant-design:filled-home'), '<svg'), 'Flattened variant filenames should render.');
assert_throws(IconNotFoundException::class, static fn () => $bundled->render('ant-design:filled/home'), 'Old nested variant paths should no longer exist.');

$viewPath = __DIR__ . '/tmp/views';
$cachePath = __DIR__ . '/tmp/cache';
remove_dir(__DIR__ . '/tmp');
@mkdir($viewPath, 0777, true);
@mkdir($cachePath, 0777, true);
file_put_contents($viewPath . '/icon.blade.php', "@icon('app:inline', ['class' => 'from-blade'])");

$blade = new BladeOne($viewPath, $cachePath, BladeOne::MODE_DEBUG);
BladeOneIcons::register($blade, $icons);

$bladeOutput = $blade->run('icon');
assert_true($bladeOutput === '<svg class="icon icon-default from-blade" aria-hidden="true"><path /></svg>', 'BladeOne @icon directive should render.');

file_put_contents($viewPath . '/empty.blade.php', "prefix @icon suffix");
$blade = new BladeOne($viewPath, $cachePath, BladeOne::MODE_DEBUG);
BladeOneIcons::register($blade, $icons);

$emptyDirectiveOutput = $blade->run('empty');
assert_true($emptyDirectiveOutput === 'prefix  suffix', 'BladeOne @icon directive without arguments should be a no-op.');

file_put_contents($viewPath . '/bundled.blade.php', "@icon('academicons:orcid', ['class' => 'from-bundled'])");
$blade = new BladeOne($viewPath, $cachePath, BladeOne::MODE_DEBUG);
BladeOneIcons::register($blade);

$bundledBladeOutput = $blade->run('bundled');
assert_true(str_contains($bundledBladeOutput, '<svg'), 'BladeOne @icon directive should render bundled SVG.');
assert_true(str_contains($bundledBladeOutput, 'viewBox="0 0 512 512"'), 'BladeOne @icon directive should use bundled sets by default.');
assert_true(str_contains($bundledBladeOutput, 'class="from-bundled"'), 'BladeOne @icon directive should pass through attributes.');

remove_dir(__DIR__ . '/tmp');

echo sprintf("OK (%d assertions)\n", $assertions);
