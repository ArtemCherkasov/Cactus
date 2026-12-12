<?php

declare(strict_types=1);

namespace Kaktus\Content;

/**
 * Замечания нормализации: что было заменено или не сохранилось.
 * Админка показывает их одноразовым сообщением после сохранения.
 */
final class Notes
{
    /** @var string[] */
    private array $notes = [];

    public function add(string $note): void
    {
        $this->notes[] = $note;
    }

    /** @return string[] */
    public function all(): array
    {
        return $this->notes;
    }

    public function count(): int
    {
        return count($this->notes);
    }
}
