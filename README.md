# BladeOne Icons

SVG icon registry and `@icon()` directive for [EFTEC BladeOne](https://github.com/EFTEC/BladeOne).

```blade
@icon('academicons:orcid')
@icon('academicons:google-scholar', ['class' => 'h-6 w-6 text-blue-600', 'aria-hidden' => 'true'])
```

## Install

```bash
composer require primetecsol/blade-one-icons primetecsol/academicons
```

## Usage

```php
use Primetecsol\BladeOneIcons\BladeOneIcons;
use Primetecsol\BladeOneIcons\IconRegistry;
use eftec\bladeone\BladeOne;

$blade = new BladeOne(__DIR__ . '/views', __DIR__ . '/cache', BladeOne::MODE_AUTO);

BladeOneIcons::register($blade);

echo $blade->run('home');
```

Each icon family is its own Composer package. Install the ones you need, then the core package discovers them automatically:

```text
primetecsol/academicons      -> @icon('academicons:orcid')
primetecsol/ant-design       -> @icon('ant-design:filled-home')
primetecsol/bootstrap-icons  -> @icon('bootstrap-icons:alarm')
```

You can also render icons directly:

```php
$icons = BladeOneIcons::createRegistry();

echo $icons->render('academicons:orcid', ['class' => 'icon icon-orcid']);
```

## Custom Icon Folders

You can still add application-specific folders when needed:

```php
$icons = BladeOneIcons::createRegistry();
$icons->addPackage('app', __DIR__ . '/resources/icons');

BladeOneIcons::register($blade, $icons);
```

## Defaults

Default attributes can be configured for all icons or per package:

```php
$icons = new IconRegistry(['class' => 'icon']);
$icons->addPackage('academicons', BladeOneIcons::resourcesPath('academicons'), [
    'class' => 'inline-block',
    'aria-hidden' => 'true',
]);
```

When multiple `class` values are provided, they are merged. Pass `null` or `false` to remove an attribute.

## Adding In-Memory Icons

```php
$icons->addSvg('academicons:custom', '<svg viewBox="0 0 20 20"><path d="..." /></svg>');
```

## Testing

```bash
composer test
```
