<?php

declare(strict_types=1);

namespace Kaktus\View;

/**
 * Логотип сайта: загруженный файл или встроенная иконка «росток».
 */
final class Brand
{
    private string $logo;

    public function __construct(string $logo)
    {
        $this->logo = trim($logo);
    }

    public function logo(): string
    {
        return $this->logo;
    }

    public function hasLogo(): bool
    {
        return $this->logo !== '';
    }

    public function mark(int $size = 24): string
    {
        if (!$this->hasLogo()) {
            return Icons::svg('sprout', $size);
        }
        return '<img class="brand__mark-img" src="' . e($this->logo) . '" alt="" width="' . $size . '" height="' . $size . '">';
    }
}
