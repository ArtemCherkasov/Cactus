<?php
/**
 * Админ-панель.
 */

declare(strict_types=1);

use Kaktus\Admin\AdminController;

require __DIR__ . '/../src/bootstrap.php';

AdminController::create()->run();
