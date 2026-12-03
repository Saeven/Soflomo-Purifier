<?php

declare(strict_types=1);

namespace Soflomo\Purifier;

use HTMLPurifier;
use Laminas\View\Helper\AbstractHelper;

class PurifierViewHelper extends AbstractHelper
{
    public const ALIAS = 'htmlPurifier';

    /** @var HTMLPurifier */
    protected $purifier;

    public function __construct(HTMLPurifier $purifier)
    {
        $this->purifier = $purifier;
    }

    /**
     * @return self|string
     */
    public function __invoke(?string $html = null)
    {
        if (null === $html) {
            return $this;
        }

        return $this->purify($html);
    }

    public function purify(string $html): string
    {
        return $this->purifier->purify($html);
    }
}
