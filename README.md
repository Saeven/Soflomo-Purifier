# Soflomo\Purifier

[![CI](https://github.com/Saeven/Soflomo-Purifier/actions/workflows/ci.yml/badge.svg)](https://github.com/Saeven/Soflomo-Purifier/actions/workflows/ci.yml)
[![Latest Stable Version](https://poser.pugx.org/saeven/zf3-purifier/v/stable)](https://packagist.org/packages/saeven/zf3-purifier)
[![License](https://poser.pugx.org/saeven/zf3-purifier/license)](LICENSE)

[HTMLPurifier](http://htmlpurifier.org/) integration for [Laminas](https://getlaminas.org/) MVC applications.

It provides:

- a `Laminas\Filter\FilterInterface` implementation, so you can purify input in your `Laminas\InputFilter` and form specifications;
- a view helper to purify HTML on the fly in view scripts;
- factories for `HTMLPurifier` and `HTMLPurifier_Config`, configurable through your application config.

This package is an actively maintained fork of the original
[juriansluiman/Soflomo-Purifier](https://github.com/juriansluiman/Soflomo-Purifier), which is no longer maintained.
The `Soflomo\Purifier` namespace is unchanged, so it is a drop-in replacement.


## Requirements

- PHP 7.4, 8.0, 8.1, 8.2, 8.3 or 8.4
- `ezyang/htmlpurifier` ^4.19
- `laminas/laminas-filter` ^2.13
- `laminas/laminas-servicemanager` ^3.10, `laminas/laminas-modulemanager` and `laminas/laminas-view` when used as an MVC module


## Installation

```shell
composer require saeven/zf3-purifier
```

If you use [laminas-component-installer](https://docs.laminas.dev/laminas-component-installer/), the module is registered for you.
Otherwise, add `Soflomo\Purifier` to the list of modules in `config/modules.config.php` (or `config/application.config.php`).


## Usage

`Soflomo\Purifier\PurifierFilter` is a regular Laminas filter. It is registered with the `FilterManager` under its
FQCN and under the `htmlpurifier` alias, so you can use it anywhere you would use `StringTrim`, `StripTags` and friends.

Scalar values are cast to string and purified; any other value (such as `null` or an array) is returned untouched.

### In a form's input filter

Attach the filter to an `Input`'s filter chain, then give the form the `InputFilter`:

```php
use Laminas\Filter\FilterPluginManager;
use Laminas\Filter\StringTrim;
use Laminas\Form\Element\Textarea;
use Laminas\Form\Form;
use Laminas\InputFilter\Input;
use Laminas\InputFilter\InputFilter;
use Soflomo\Purifier\PurifierFilter;

final class ArticleForm extends Form
{
    public function __construct(FilterPluginManager $filters)
    {
        parent::__construct('article');

        $this->add([
            'type'    => Textarea::class,
            'name'    => 'body',
            'options' => ['label' => 'Body'],
        ]);

        $body = new Input('body');
        $body->setRequired(true);
        $body->getFilterChain()
            ->attach(new StringTrim())
            ->attach($filters->get(PurifierFilter::class));

        $inputFilter = new InputFilter();
        $inputFilter->add($body);

        $this->setInputFilter($inputFilter);
    }
}

// in a factory: new ArticleForm($container->get('FilterManager'));

$form->setData(['body' => '<p>Hello <script>alert(1)</script>world</p>']);
if ($form->isValid()) {
    $form->getData()['body']; // '<p>Hello world</p>'
}
```

Pulling the filter from the `FilterManager` gives you an instance built on the shared `HTMLPurifier` service, configured
from your [global configuration](#global-configuration). To pass [per-instance options](#per-instance-configuration),
use `$filters->build(PurifierFilter::class, ['purifier_config' => [...]])`.

You can also create the filter yourself, without the service manager:

```php
$body->getFilterChain()->attach(new PurifierFilter(new HTMLPurifier()));

// or with per-instance HTMLPurifier configuration
$body->getFilterChain()->attach(new PurifierFilter(new HTMLPurifier(), [
    'purifier_config' => ['HTML.AllowedElements' => 'p, a, strong, em'],
]));
```

### In an input filter specification

When forms and input filters are configured with array specifications, use `htmlpurifier` (or
`PurifierFilter::class`) as the filter `name`.

A `Form` implementing `InputFilterProviderInterface`:

```php
use Laminas\Form\Form;
use Laminas\InputFilter\InputFilterProviderInterface;

final class MyForm extends Form implements InputFilterProviderInterface
{
    public function init(): void
    {
        $this->add([
            'name'       => 'text',
            'options'    => ['label' => 'Text'],
            'attributes' => ['type' => 'textarea'],
        ]);
    }

    public function getInputFilterSpecification(): array
    {
        return [
            'text' => [
                'required' => true,
                'filters'  => [
                    ['name' => 'stringtrim'],
                    ['name' => 'htmlpurifier'],
                ],
            ],
        ];
    }
}
```

or an `InputFilter`:

```php
use Laminas\InputFilter\InputFilter;

final class MyInputFilter extends InputFilter
{
    public function init(): void
    {
        $this->add([
            'name'     => 'text',
            'required' => true,
            'filters'  => [
                ['name' => 'stringtrim'],
                ['name' => 'htmlpurifier'],
            ],
        ]);
    }
}
```

If you pull these from their plugin managers (`FormElementManager` and `InputFilterManager`), this works out of the box.
If not, please read [how to inject the filter plugin manager](#injecting-the-filtermanager).

### In view scripts

If for some reason you want to use the filter in your view templates, you also have a view helper available.
Please be aware that HTMLPurifier is not a very fast library and as such, filtering on every request can be a significant performance bottleneck. Be advised to use a caching mechanism to cache the output of the filtered html. The view helper is available under the key `htmlPurifier`:

```php
<?php echo $this->htmlPurifier()->purify($foo->getText()) ?>
```

And there is a shorthand available too:

```php
<?php echo $this->htmlPurifier($foo->getText()) ?>
```


### Configuring HTMLPurifier

HTMLPurifier uses the class `HTMLPurifier_Config` to configure its rules. Most configuration rules are based on a key/value pair: `$config->set('HTML.Doctype', 'HTML 4.01 Transitional')`.

#### Global configuration

The `HTMLPurifier_Config` key/value storage is exposed by **Soflomo\Purifier** as an associative array in your application configuration, so you can customize the default `HTMLPurifier_Config` instance like this:

```php
return [
    'soflomo_purifier' => [
        'config' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional'
        ],
    ],
];
```

The configuration factory also handles a `definitions` sub array to add custom definitions to the purifier, as [documented here](http://htmlpurifier.org/docs/enduser-customize.html).

For example:

```php
return [
    'soflomo_purifier' => [
        'config' => [
            'HTML.DefinitionID' => 'my custom definitions',
        ], 
        'definitions' => [
            'HTML' => [
                'addAttribute' => [
                    [ 'a', 'target', 'Enum#_blank,_self,_target,_top' ]
                ],
            ],
        ],
    ],
];
```

This will add a `HTMLPurifier_AttrDef_Enum` definition for the `target` attribute of the `a` element.
Note that an arbitrary value for the `HTML.DefinitionID` config key is required to correctly load the definition.

Definitions can also be set under the `definitions` key in the `config` array. These will override the key in the `soflomo_purifier` array.

Each method can be given either a single invocation (`'addAttribute' => ['a', 'target', 'Text']`) or a list of invocations
(`'addAttribute' => [['a', 'target', 'Text'], ['span', 'foo', 'Bool']]`), with any number of arguments
(for example `'addElement' => ['section', 'Block', 'Flow', 'Common']`).

When a definition cache is configured (e.g. `Cache.SerializerPath`) and the definition is already cached, the cached
definition is used and the `definitions` are not re-applied. Change `HTML.DefinitionID` (or `HTML.DefinitionRev`) when you change your definitions.

#### Per-instance configuration

You can also set a different configuration each time you add the filter with a spec using the usual `options` key:

```php
class MyInputFilter extends Laminas\InputFilter\InputFilter
{
    public function init()
    {
        $this->add([
            'name'     => 'text',
            'required' => true,
            'filters'  => [
                [ 'name' => 'stringtrim' ],
                [
                    'name' => 'htmlpurifier',
                    'options' => [
                        'purifier_config' => [
                            'HTML.AllowedElements' => 'a, span'
                        ],
                    ],
                ],
            ],
        ]);
    }
}
```

### Injecting the FilterManager

If you instantiate your forms or your input filters manually with the `new` keyword, rather than pulling them from their respective plugin managers (i.e. `FormElementManager` and `InputFilterManager`), the `FilterManager` is not injected automatically into their factories, and these will resort to use a default one.

As such, you get a `ServiceNotFoundException: Laminas\Filter\FilterPluginManager::get was unable to fetch or create an instance for htmlpurifier`. This means the filter plugin manager was lazily instantiated, and does not know about the `htmlpurifier` plugin.

You can hack your way through this by executing the initializers manually:

```php
$form = new MyForm();
$formElementManager = $serviceManager->get('FormElementManager');
$formElementManager->injectFactory($form);

// same goes for input filters
$inputFilter = new MyInputFilter();
$inputFilterManager = $serviceManager->get('InputFilterManager');
$inputFilterManager->populateFactory($inputFilter);
```

It is however strongly advised to pull forms and input filters from their respective plugin managers, and use the `init()` method (which will be invoked after all the factories are injected) when applicable.


### Performance optimization

HTMLPurifier is not the fastest library. It uses a large number of classes and files so autoloading can be cumbersome.

Luckily, you can [create a standalone version](http://htmlpurifier.org/live/INSTALL) of the HTMLPurifier class, where a single file contains most of the classes.

The script in `vendor/bin/purifier-generate-standalone` generates this file for you. The standalone file is created inside `vendor/ezyang/htmlpurifier/library` so make sure you can write in that directory.

**Soflomo\Purifier** helps you using this standalone version with the configuration option `soflomo_purifier.standalone`.

For example, you could add this in your `config/autoload/local.php`:

```php
return [
    'soflomo_purifier' => [
        'standalone' => true,
    ],
];
```

If you want to place the standalone file somewhere else, you can set its path too:

```php
return [
    'soflomo_purifier' => [
        'standalone'      => true,
        'standalone_path' => 'path/to/HTMLPurifier.standalone.php',
    ],
];
```

**Note:** HTMLPurifier's maintenance scripts are not included in its dist archive, so the generator needs HTMLPurifier installed from source:

```shell
composer reinstall ezyang/htmlpurifier --prefer-source
vendor/bin/purifier-generate-standalone
```


## Development

```shell
composer install
composer test           # PHPUnit
composer test-coverage  # PHPUnit with coverage (requires Xdebug or PCOV); CI requires 100% line coverage
composer cs             # Laminas coding standard (phpcs); `composer csfix` fixes what it can
composer stan           # PHPStan
composer check          # all of the above
```

GitHub Actions runs the test suite against PHP 7.4 to 8.4, with both the lowest and highest allowed dependency versions,
on every push and pull request.


## License

BSD-3-Clause. See [LICENSE](LICENSE).
