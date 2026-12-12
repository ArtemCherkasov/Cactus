<?php

declare(strict_types=1);

namespace Kaktus\Admin;

use Kaktus\Config;
use Kaktus\Content\Normalizer;
use Kaktus\Content\Notes;
use Kaktus\Content\PhotoResolver;
use Kaktus\Content\Repository;
use Kaktus\Content\Sanitizer;
use Kaktus\Content\Sections;
use Kaktus\Content\VideoResolver;
use Kaktus\Http\AdminAuth;
use Kaktus\Http\Session;
use Kaktus\Media\Uploader;
use Kaktus\View\Renderer;

/**
 * Админ-панель: вход по паролю, редактирование разделов, загрузка картинок.
 * Сохранение — обычной отправкой формы (CSRF-токен обязателен).
 */
final class AdminController
{
    private Repository $repository;
    private Renderer $view;
    private Sanitizer $sanitizer;
    private Uploader $uploader;
    private Notes $notes;
    private string $error = '';

    public function __construct(
        Repository $repository,
        Renderer $view,
        Sanitizer $sanitizer,
        Uploader $uploader,
        Notes $notes
    ) {
        $this->repository = $repository;
        $this->view = $view;
        $this->sanitizer = $sanitizer;
        $this->uploader = $uploader;
        $this->notes = $notes;
    }

    public static function create(): self
    {
        $notes = new Notes();
        return new self(
            Repository::app(),
            Renderer::create(),
            new Sanitizer(new PhotoResolver(Config::root()), new VideoResolver(Config::root()), $notes),
            new Uploader($notes),
            $notes
        );
    }

    public function run(): void
    {
        Session::boot();
        $this->handleAction();

        $authed = AdminAuth::isAuthenticated();
        $flash = Session::takeFlash();

        $section = Normalizer::str($_GET['section'] ?? 'home');
        if (!Sections::exists($section)) {
            $section = 'home';
        }

        $content = $this->repository->read();
        $formHtml = $authed ? SectionForms::for($section, $content) : '';

        $favicon = (string)($content['brand']['logo'] ?? '');

        $this->view->share([
            'csrf' => Session::csrf(),
            'authed' => $authed,
            'sections' => Sections::LABELS,
        ]);

        $this->view->render('admin/page', [
            'section' => $section,
            'formHtml' => $formHtml,
            'error' => $this->error,
            'saved' => isset($_GET['saved']),
            'saveError' => isset($_GET['error']),
            'flash' => $flash,
            'demoPassword' => !Config::hasEnvPassword(),
            'favicon' => $favicon !== '' ? $favicon : 'assets/images/logo.webp',
        ]);
    }

    private function handleAction(): void
    {
        $action = Normalizer::str($_POST['action'] ?? '');

        if ($action === 'login') {
            if (!Session::checkCsrf($_POST['csrf'] ?? null)) {
                $this->error = 'Сессия устарела, попробуйте ещё раз.';
                return;
            }
            if (AdminAuth::attempt(Normalizer::str($_POST['password'] ?? ''))) {
                $this->redirect();
            }
            $this->error = 'Неверный пароль.';
            sleep(1);
            return;
        }

        if ($action === 'logout') {
            if (Session::checkCsrf($_POST['csrf'] ?? null)) {
                AdminAuth::logout();
            }
            $this->redirect();
            return;
        }

        if ($action === 'save') {
            if (!AdminAuth::isAuthenticated()) {
                $this->redirect();
                return;
            }

            $section = Normalizer::str($_POST['section'] ?? '');
            if (!Session::checkCsrf($_POST['csrf'] ?? null) || !Sections::exists($section)) {
                $this->redirect('?error=1');
                return;
            }

            $posted = (array)($_POST['content'][$section] ?? []);
            $tree = $this->uploader->tree($_FILES);
            $sectionUploads = $tree['content'][$section] ?? [];
            if (is_array($sectionUploads) && $sectionUploads !== []) {
                $this->uploader->apply($posted, $sectionUploads);
            }
            $this->uploader->applyCaptures($posted);

            $data = $this->sanitizer->section($section, $posted);
            $ok = $data !== null && $this->repository->writeSection($section, $data);
            if ($ok) {
                foreach ($this->notes->all() as $note) {
                    Session::addFlash($note);
                }
            }

            $this->redirect('?section=' . urlencode($section) . ($ok ? '&saved=1' : '&error=1'));
        }
    }

    private function redirect(string $query = ''): void
    {
        $self = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
        header('Location: ' . $self . $query, true, 303);
        exit;
    }
}
