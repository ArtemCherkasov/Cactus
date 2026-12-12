<?php

declare(strict_types=1);

namespace Kaktus\Media;

use Kaktus\Config;
use Kaktus\Content\Normalizer;
use Kaktus\Content\Notes;

/**
 * Загрузка файлов из админки: файл с устройства → assets/uploads.
 * Имена полей файлов совпадают с именами полей путей, поэтому загруженный
 * файл просто подставляется в данные формы перед нормализацией.
 */
final class Uploader
{
    private const IMAGES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
    ];

    private const VIDEOS = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
    ];

    private Notes $notes;

    public function __construct(Notes $notes)
    {
        $this->notes = $notes;
    }

    /** $_FILES-подобный массив → дерево, повторяющее имена полей. */
    public function tree(array $files): array
    {
        if (!isset($files['tmp_name'])) {
            $tree = [];
            foreach ($files as $key => $child) {
                if (is_array($child)) {
                    $tree[$key] = $this->tree($child);
                }
            }
            return $tree;
        }

        if (is_array($files['tmp_name'])) {
            $tree = [];
            foreach (array_keys($files['tmp_name']) as $index) {
                $branch = [];
                foreach ($files as $prop => $values) {
                    $branch[$prop] = is_array($values) ? ($values[$index] ?? null) : $values;
                }
                $tree[$index] = $this->tree($branch);
            }
            return $tree;
        }

        return [
            'name' => (string)($files['name'] ?? ''),
            'tmp_name' => (string)($files['tmp_name'] ?? ''),
            'size' => (int)($files['size'] ?? 0),
            'error' => (int)($files['error'] ?? UPLOAD_ERR_NO_FILE),
        ];
    }

    /** Сохраняет один загруженный файл и возвращает путь относительно корня сайта. */
    public function store(array $file): string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE || $error === UPLOAD_ERR_NO_TMP_DIR) {
            return '';
        }

        $original = basename(Normalizer::str($file['name'] ?? ''));

        if ($error !== UPLOAD_ERR_OK) {
            $this->notes->add('Не удалось загрузить файл «' . $original . '» — попробуйте выбрать его ещё раз.');
            return '';
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return '';
        }

        [$extension, $prefix, $limit] = $this->detect($tmp);
        if ($extension === '') {
            $this->notes->add(
                'Файл «' . $original . '» не похож на изображение или видео: подойдут JPG, PNG, WEBP, GIF, MP4, WEBM или OGV.'
            );
            return '';
        }

        // Размер берём у самого файла, а не из данных формы.
        $size = (int)@filesize($tmp);
        if ($size <= 0) {
            $this->notes->add('Файл «' . $original . '» пустой.');
            return '';
        }
        if ($size > $limit) {
            $this->notes->add(
                'Файл «' . $original . '» больше ' . (int)($limit / 1024 / 1024) . ' МБ — уменьшите его и загрузите снова.'
            );
            return '';
        }

        $dir = Config::uploadDirAbs();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            $this->notes->add('Не удалось создать папку assets/uploads — проверьте права на запись в assets/.');
            return '';
        }

        $name = $prefix . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $extension;
        if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
            $this->notes->add('Не удалось сохранить файл в assets/uploads — проверьте права на запись.');
            return '';
        }

        return Config::uploadDir() . '/' . $name;
    }

    /** Подставляет пути загруженных файлов в данные формы (по совпадению имён полей). */
    public function apply(array &$data, array $files): void
    {
        foreach ($files as $key => $node) {
            if (!is_array($node)) {
                continue;
            }
            if (isset($node['tmp_name'], $node['error'])) {
                $stored = $this->store($node);
                if ($stored !== '') {
                    $data[$key] = $stored;
                }
                continue;
            }
            if (isset($data[$key]) && is_array($data[$key])) {
                $this->apply($data[$key], $node);
            }
        }
    }

    /**
     * Превью видео, снятое браузером (data:URL в поле poster_data).
     * Используется только если админ не выбрал свой постер.
     */
    public function applyCaptures(array &$data): void
    {
        if (isset($data['poster_data'])) {
            $capture = $data['poster_data'];
            unset($data['poster_data']);
            if (is_string($capture) && $capture !== '' && empty($data['poster'])) {
                $stored = $this->storeDataUrl($capture);
                if ($stored !== '') {
                    $data['poster'] = $stored;
                }
            }
        }

        foreach ($data as &$child) {
            if (is_array($child)) {
                $this->applyCaptures($child);
            }
        }
        unset($child);
    }

    /** Сохраняет картинку из data:URL и возвращает путь относительно корня сайта. */
    public function storeDataUrl(string $dataUrl): string
    {
        if (!preg_match('~^data:image/(?:jpeg|jpg|png|webp);base64,([A-Za-z0-9+/=\r\n]+)$~', $dataUrl, $match)) {
            return '';
        }

        $binary = base64_decode($match[1], true);
        if ($binary === false || $binary === '') {
            return '';
        }
        if (strlen($binary) > Config::maxUploadBytes()) {
            return '';
        }

        $info = @getimagesizefromstring($binary);
        $type = is_array($info) ? (int)($info[2] ?? 0) : 0;
        if (!isset(self::IMAGES[$type])) {
            return '';
        }

        $dir = Config::uploadDirAbs();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return '';
        }

        $name = 'poster-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . self::IMAGES[$type];
        if (@file_put_contents($dir . '/' . $name, $binary) === false) {
            return '';
        }

        return Config::uploadDir() . '/' . $name;
    }

    /**
     * Определяет тип файла по содержимому.
     *
     * @return array{0:string,1:string,2:int} расширение, префикс имени, лимит размера
     */
    private function detect(string $tmp): array
    {
        $info = @getimagesize($tmp);
        $type = is_array($info) ? (int)($info[2] ?? 0) : 0;
        if (isset(self::IMAGES[$type])) {
            return [self::IMAGES[$type], 'img-', Config::maxUploadBytes()];
        }

        $mime = $this->mime($tmp);
        if (isset(self::VIDEOS[$mime])) {
            return [self::VIDEOS[$mime], 'vid-', Config::maxVideoBytes()];
        }

        return ['', '', 0];
    }

    private function mime(string $tmp): string
    {
        if (!function_exists('finfo_open')) {
            return '';
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return '';
        }
        $mime = (string)finfo_file($finfo, $tmp);
        finfo_close($finfo);
        return strtolower(trim(explode(';', $mime)[0]));
    }
}
