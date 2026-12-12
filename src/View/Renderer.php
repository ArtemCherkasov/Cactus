<?php

declare(strict_types=1);

namespace Kaktus\View;

use Kaktus\Config;

/**
 * Минимальный рендерер PHP-шаблонов из templates/.
 */
final class Renderer
{
    private string $templateDir;
    private array $shared = [];

    public function __construct(string $templateDir)
    {
        $this->templateDir = rtrim($templateDir, '/\\');
    }

    public static function create(): self
    {
        return new self(Config::root() . '/templates');
    }

    /** Общие переменные, доступные во всех шаблонах. */
    public function share(array $data): void
    {
        $this->shared = array_replace($this->shared, $data);
    }

    public function render(string $template, array $data = []): void
    {
        $view = $this;
        extract($data + $this->shared, EXTR_SKIP);
        require $this->templateDir . '/' . $template . '.php';
    }

    public function partial(string $template, array $data = []): void
    {
        $this->render($template, $data);
    }
}
