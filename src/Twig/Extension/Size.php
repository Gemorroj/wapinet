<?php

namespace App\Twig\Extension;

use App\Service\ByteSize;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class Size extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('wapinet_size', $this->getSize(...)),
        ];
    }

    public function getSize(int|float|null $fileSizeInBytes): string
    {
        return ByteSize::format($fileSizeInBytes);
    }
}
