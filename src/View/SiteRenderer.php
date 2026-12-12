<?php

declare(strict_types=1);

namespace Kaktus\View;

use Kaktus\Content\Repository;

/**
 * Каркас публичных страниц: общие данные + рендер шаблона.
 */
final class SiteRenderer
{
    private Renderer $view;
    private array $content;

    public function __construct(Renderer $view, array $content)
    {
        $this->view = $view;
        $this->content = $content;
    }

    public static function create(?Repository $repository = null): self
    {
        $repository = $repository ?? Repository::app();
        return new self(Renderer::create(), $repository->read());
    }

    public function content(): array
    {
        return $this->content;
    }

    /** Рендер страницы: $template — путь внутри templates/, $active — имя текущей страницы без .php. */
    public function page(string $template, string $active, array $data = []): void
    {
        $content = $this->content;
        $this->view->share([
            'active' => $active,
            'contacts' => $content['contacts'] ?? [],
            'brand' => new Brand((string)($content['brand']['logo'] ?? '')),
            'nav' => Navigation::links(),
        ]);
        $this->view->render($template, $data);
    }
}
