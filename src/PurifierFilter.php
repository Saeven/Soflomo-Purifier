<?php

declare(strict_types=1);

namespace Soflomo\Purifier;

use HTMLPurifier;
use Laminas\Filter\AbstractFilter;
use Soflomo\Purifier\Factory\HtmlPurifierConfigFactory;
use Traversable;

use function is_scalar;

/**
 * @extends AbstractFilter<array{purifier_config: array<string, mixed>}>
 */
class PurifierFilter extends AbstractFilter
{
    public const ALIAS = 'htmlpurifier';

    /** @var HTMLPurifier */
    protected $purifier;

    /** @var array{purifier_config: array<string, mixed>} */
    protected $options = [
        'purifier_config' => [],
    ];

    /**
     * @param array<string, mixed>|Traversable<string, mixed>|null $options
     */
    public function __construct(HTMLPurifier $purifier, ?iterable $options = null)
    {
        $this->purifier = $purifier;

        if (! empty($options)) {
            $this->setOptions($options);
        }
    }

    /**
     * Purify scalar input; any other value (null, arrays, objects) is returned untouched.
     *
     * @param mixed $value
     * @return mixed
     */
    public function filter($value)
    {
        if (! is_scalar($value)) {
            return $value;
        }

        $value       = (string) $value;
        $configArray = $this->getPurifierConfig();

        if (empty($configArray)) {
            return $this->purifier->purify($value);
        }

        return $this->purifier->purify($value, HtmlPurifierConfigFactory::createConfig($configArray));
    }

    /**
     * @return array<string, mixed>
     */
    public function getPurifierConfig(): array
    {
        return $this->options['purifier_config'];
    }

    /**
     * @param array<string, mixed> $config
     */
    public function setPurifierConfig(array $config): void
    {
        $this->options['purifier_config'] = $config;
    }
}
