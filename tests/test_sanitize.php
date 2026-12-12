<?php
/**
 * Тесты нормализации контента, путей к картинкам и загрузки файлов.
 * Запуск только из консоли:
 *     C:\xampp\php\php.exe tests\test_sanitize.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use Kaktus\Admin\Fields;
use Kaktus\Config;
use Kaktus\Content\Defaults;
use Kaktus\Content\Notes;
use Kaktus\Content\PhotoResolver;
use Kaktus\Content\Repository;
use Kaktus\Content\Sanitizer;
use Kaktus\Content\VideoResolver;
use Kaktus\Media\Uploader;

require __DIR__ . '/../src/bootstrap.php';

$passed = 0;
$failed = 0;

function assert_test(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  ✓ $message\n";
    } else {
        $failed++;
        echo "  ✗ $message\n";
    }
}

function assert_str(string $expected, string $actual, string $message): void
{
    assert_test($expected === $actual, "$message (ожидание: '$expected', получено: '$actual')");
}

$notes = new Notes();
$photos = new PhotoResolver(Config::root());
$videos = new VideoResolver(Config::root());
$sanitizer = new Sanitizer($photos, $videos, $notes);
$uploader = new Uploader($notes);

echo "=== Тесты sanitize ===\n\n";

// ======================== STAFF ========================
echo "--- staff ---\n";

// 1. Пустое фото сотрудника → должно подставиться дефолтное
$staff = $sanitizer->staff([
    'title' => 'Команда',
    'subtitle' => 'Наши педагоги',
    'members' => [
        ['name' => 'Тест', 'position' => '', 'bio' => '', 'photo' => ''],
    ],
]);
assert_test(!empty($staff['members'][0]['photo']), 'staff: пустое фото заменяется на дефолтное');
assert_test(str_starts_with($staff['members'][0]['photo'], 'assets/images/staff-'), 'staff: дефолтное фото из assets/images/staff-');
assert_str('Тест', $staff['members'][0]['name'], 'staff: имя сохраняется');

// 2. Полностью пустая строка → удаляется
$staff2 = $sanitizer->staff([
    'title' => '', 'subtitle' => '',
    'members' => [
        ['name' => '', 'position' => '', 'bio' => '', 'photo' => ''],
    ],
]);
assert_test(empty($staff2['members']), 'staff: полностью пустая строка удаляется');

// 3. Несколько сотрудников, некоторые пустые
$staff3 = $sanitizer->staff([
    'title' => '', 'subtitle' => '',
    'members' => [
        ['name' => 'Анна', 'position' => '', 'bio' => '', 'photo' => ''],
        ['name' => '', 'position' => '', 'bio' => '', 'photo' => ''],
        ['name' => 'Марина', 'position' => 'Заведующая', 'bio' => 'Она', 'photo' => 'assets/images/staff-2.webp'],
    ],
]);
assert_test(count($staff3['members']) === 2, 'staff: пустая строка удалена, живые остались');
assert_test(!empty($staff3['members'][0]['photo']), 'staff: у первого дефолтное фото');
assert_str('Анна', $staff3['members'][0]['name'], 'staff: имя первого сохранено');
assert_str('Марина', $staff3['members'][1]['name'], 'staff: имя второго сохранено');

// 4. Несуществующий файл фото → подставить дефолтное
$staff4 = $sanitizer->staff([
    'title' => '', 'subtitle' => '',
    'members' => [
        ['name' => 'Тест', 'position' => '', 'bio' => '', 'photo' => 'assets/images/nonexistent.webp'],
    ],
]);
assert_test(!empty($staff4['members'][0]['photo']), 'staff: несуществующее фото заменяется на дефолтное');

// 5. Строка с заполненным photo но пустыми контентными полями → удаляется
$staff5 = $sanitizer->staff([
    'title' => '', 'subtitle' => '',
    'members' => [
        ['name' => '', 'position' => '', 'bio' => '', 'photo' => 'assets/images/staff-1.webp'],
    ],
]);
assert_test(empty($staff5['members']), 'staff: строка с photo но без name/position/bio удаляется');

// 6. Строка с заполненным bio но пустыми name/position → сохраняется
$staff6 = $sanitizer->staff([
    'title' => '', 'subtitle' => '',
    'members' => [
        ['name' => '', 'position' => '', 'bio' => 'Опытный педагог', 'photo' => 'assets/images/staff-1.webp'],
    ],
]);
assert_test(count($staff6['members']) === 1, 'staff: строка с bio сохраняется даже без name/position');

// 7. Семь строк: фолбэк-фото всегда существует на диске
$many = [];
for ($i = 0; $i < 7; $i++) {
    $many[] = ['name' => 'Сотрудник ' . $i, 'position' => '', 'bio' => '', 'photo' => ''];
}
$staff7 = $sanitizer->staff(['title' => '', 'subtitle' => '', 'members' => $many]);
$missingPhotos = [];
foreach ($staff7['members'] as $row) {
    if ($row['photo'] === '' || !file_exists(Config::root() . '/' . $row['photo'])) {
        $missingPhotos[] = $row['photo'];
    }
}
assert_test(count($staff7['members']) === 7, 'staff: 7 сотрудников сохраняются');
assert_test($missingPhotos === [], 'staff: у каждого сотрудника фолбэк-фото существует на диске');

// 8. Замена несуществующего фото фиксируется для админки
$notesBefore = $notes->count();
$sanitizer->staff([
    'title' => '', 'subtitle' => '',
    'members' => [
        ['name' => 'Тест', 'position' => '', 'bio' => '', 'photo' => 'assets/images/typo.webp'],
    ],
]);
assert_test($notes->count() > $notesBefore, 'staff: подмена фото попадает в заметки');

// ======================== ПУТИ К КАРТИНКАМ ========================
echo "\n--- photo paths ---\n";

assert_str('assets/images/staff-1.webp', $photos->resolve('staff-1.webp'), 'photo: голое имя ищется в assets/images');
assert_str('assets/images/staff-1.webp', $photos->resolve('assets/images/staff-1.webp'), 'photo: корректный путь сохраняется');
assert_str('assets/images/staff-1.webp', $photos->resolve('./assets/images/staff-1.webp'), 'photo: ./ в начале нормализуется');
assert_str('', $photos->resolve('assets/images'), 'photo: каталог не считается фото');
assert_str('', $photos->resolve('includes/config.php'), 'photo: не-картинка отбрасывается');
assert_str('', $photos->resolve('https://example.com/a.jpg'), 'photo: внешний URL отбрасывается');
assert_str('', $photos->resolve('assets/images/../../../windows/win.ini'), 'photo: выход за пределы проекта отбрасывается');

$originals = glob(Config::root() . '/storage/media/originals/*');
$storageFile = $originals !== false && $originals !== []
    ? 'storage/media/originals/' . basename($originals[0])
    : 'storage/media/originals/none.jpg';
assert_str('', $photos->resolve($storageFile), 'photo: файлы из storage не принимаются');

// Видео: только assets/media и assets/uploads
assert_str('assets/media/den-dobroty.mp4', $videos->resolve('assets/media/den-dobroty.mp4'), 'video: корректный путь сохраняется');
assert_str('', $videos->resolve('assets/images/home-1.webp'), 'video: картинка не считается видео');
assert_str('', $videos->resolve($storageFile), 'video: файлы из storage не принимаются');
assert_str('', $videos->resolve('https://example.com/a.mp4'), 'video: внешний URL отбрасывается');

// ======================== ЗАГРУЗКА ФОТО ========================
echo "\n--- uploads ---\n";

// Нормализация $_FILES в дерево по именам полей
$files = [
    'name' => ['staff' => ['members' => ['r1' => ['photo' => 'anna.jpg']]]],
    'type' => ['staff' => ['members' => ['r1' => ['photo' => 'image/jpeg']]]],
    'tmp_name' => ['staff' => ['members' => ['r1' => ['photo' => '/tmp/php123']]]],
    'error' => ['staff' => ['members' => ['r1' => ['photo' => UPLOAD_ERR_OK]]]],
    'size' => ['staff' => ['members' => ['r1' => ['photo' => 2048]]]],
];
$tree = $uploader->tree($files);
$leaf = $tree['staff']['members']['r1']['photo'];
assert_str('anna.jpg', $leaf['name'], 'uploads: имя файла в дереве');
assert_str('/tmp/php123', $leaf['tmp_name'], 'uploads: tmp_name в дереве');
assert_test($leaf['error'] === UPLOAD_ERR_OK, 'uploads: код ошибки в дереве');

// Пустой input файла не затирает текущее фото
$data = ['members' => ['r1' => ['name' => 'A', 'photo' => 'assets/images/staff-1.webp']]];
$uploader->apply($data, [
    'members' => ['r1' => ['photo' => ['name' => '', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE]]],
]);
assert_str('assets/images/staff-1.webp', $data['members']['r1']['photo'], 'uploads: пустой input не трогает фото');

// Ошибка загрузки попадает в заметки и не меняет данные
$notesBefore = $notes->count();
$storedPath = $uploader->store(['name' => 'big.jpg', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_INI_SIZE]);
assert_str('', $storedPath, 'uploads: при ошибке путь не возвращается');
assert_test($notes->count() > $notesBefore, 'uploads: ошибка загрузки видна в админке');

// Кадр, снятый браузером из видео (data:URL) → файл превью
$pngData = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
$captured = ['type' => 'video', 'src' => 'assets/media/den-dobroty.mp4', 'poster' => '', 'poster_data' => $pngData];
$uploader->applyCaptures($captured);
assert_test(str_starts_with((string)$captured['poster'], 'assets/uploads/poster-'), 'uploads: кадр из видео сохраняется как превью');
assert_test(!isset($captured['poster_data']), 'uploads: служебное поле poster_data убирается');
$capturedFile = Config::root() . '/' . $captured['poster'];
assert_test(is_file($capturedFile), 'uploads: файл превью создан');
@unlink($capturedFile);

// Вложенные строки (галерея) тоже обрабатываются
$nested = ['gallery' => ['r1' => ['poster' => '', 'poster_data' => $pngData]]];
$uploader->applyCaptures($nested);
assert_test(str_starts_with((string)($nested['gallery']['r1']['poster'] ?? ''), 'assets/uploads/poster-'), 'uploads: превью находится во вложенных строках');
@unlink(Config::root() . '/' . $nested['gallery']['r1']['poster']);

// Ручной постер админа важнее автоматического
$manual = ['poster' => 'assets/images/video-den-dobroty.webp', 'poster_data' => $pngData];
$uploader->applyCaptures($manual);
assert_str('assets/images/video-den-dobroty.webp', $manual['poster'], 'uploads: ручной постер не перезаписывается');

// Мусор вместо data:URL игнорируется
$badCapture = ['poster' => '', 'poster_data' => 'data:image/png;base64,not-base64!!'];
$uploader->applyCaptures($badCapture);
assert_str('', $badCapture['poster'], 'uploads: битый data:URL отбрасывается');

// ======================== HOME / GALLERY ========================
echo "\n--- home / gallery ---\n";

$home = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['src' => '', 'alt' => 'Описание'],
    ],
]);
$hasEmptySrc = false;
foreach ($home['gallery'] as $g) {
    if ($g['src'] === '') {
        $hasEmptySrc = true;
    }
}
assert_test(!$hasEmptySrc, 'gallery: нет пустых src');

$home2 = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['src' => 'assets/images/nonexistent.webp', 'alt' => 'Описание'],
    ],
]);
$hasEmptySrc2 = false;
foreach ($home2['gallery'] as $g) {
    if ($g['src'] === '' || !file_exists(Config::root() . '/' . $g['src'])) {
        $hasEmptySrc2 = true;
    }
}
assert_test(!$hasEmptySrc2, 'gallery: нет несуществующих src');

$home3 = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['src' => 'assets/images/home-1.webp', 'alt' => 'Тест'],
    ],
]);
assert_test(count($home3['gallery']) === 1, 'gallery: валидные фото не удаляются');
assert_str('image', $home3['gallery'][0]['type'], 'gallery: без явного типа элемент считается фото');

// 9. Видео в галерее сохраняется как видео
$homeVideo = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['type' => 'video', 'src' => 'assets/media/den-dobroty.mp4', 'alt' => 'День доброты', 'poster' => 'assets/images/video-den-dobroty.webp'],
    ],
]);
assert_test(count($homeVideo['gallery']) === 1, 'gallery: видео сохраняется');
assert_str('video', $homeVideo['gallery'][0]['type'], 'gallery: тип видео сохранён');
assert_str('assets/media/den-dobroty.mp4', $homeVideo['gallery'][0]['src'], 'gallery: путь к видео сохранён');
assert_str('День доброты', $homeVideo['gallery'][0]['alt'], 'gallery: подпись видео сохранена');
assert_str('assets/images/video-den-dobroty.webp', $homeVideo['gallery'][0]['poster'], 'gallery: превью видео сохранено');

// Битое превью просто отбрасывается, видео остаётся
$homeBadPoster = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['type' => 'video', 'src' => 'assets/media/den-dobroty.mp4', 'alt' => 'День доброты', 'poster' => 'assets/images/nope.webp'],
    ],
]);
assert_test(count($homeBadPoster['gallery']) === 1, 'gallery: видео с битым превью остаётся');
assert_str('', $homeBadPoster['gallery'][0]['poster'] ?? '', 'gallery: битое превью отбрасывается');

// 10. Битое видео не превращается в фото и удаляется из блока
$notesBefore = $notes->count();
$homeBadVideo = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['type' => 'video', 'src' => 'assets/media/nonexistent.mp4', 'alt' => 'Нет файла'],
    ],
]);
assert_test(empty($homeBadVideo['gallery']), 'gallery: видео с несуществующим файлом пропускается');
assert_test($notes->count() > $notesBefore, 'gallery: пропущенное видео попадает в заметки');

// 11. Расширение .mp4 включает видео даже при type=image
$homePromoted = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [],
    'gallery' => [
        ['type' => 'image', 'src' => 'assets/media/den-dobroty.mp4', 'alt' => 'День доброты'],
    ],
]);
assert_str('video', $homePromoted['gallery'][0]['type'] ?? '', 'gallery: mp4 автоматически становится видео');

$home4 = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [
        ['value' => '', 'label' => ''],
    ],
    'features' => [],
    'gallery' => [],
]);
assert_test(empty($home4['stats']), 'stats: полностью пустая строка удаляется');

$home5 = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [
        ['value' => '10', 'label' => ''],
    ],
    'features' => [],
    'gallery' => [],
]);
assert_test(count($home5['stats']) === 1, 'stats: частично заполненная строка сохраняется');
assert_str('10', $home5['stats'][0]['value'], 'stats: значение сохранено');

$home6 = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [
        ['icon' => '', 'title' => '', 'text' => ''],
    ],
    'gallery' => [],
]);
assert_test(empty($home6['features']), 'features: полностью пустая строка удаляется');

$home7 = $sanitizer->home([
    'heroBadge' => '', 'heroTitle' => '', 'heroSubtitle' => '',
    'heroPrimaryCta' => '', 'heroSecondaryCta' => '',
    'aboutTitle' => '', 'galleryTitle' => '', 'aboutParagraphs' => '',
    'stats' => [],
    'features' => [
        ['icon' => 'nonexistent-icon', 'title' => 'Тест', 'text' => 'Описание'],
    ],
    'gallery' => [],
]);
assert_test(count($home7['features']) === 1, 'features: строка с невалидной иконкой сохраняется');
assert_str('star', $home7['features'][0]['icon'], 'features: невалидная иконка заменена на star');

// ======================== EVENTS ========================
echo "\n--- events ---\n";

$events = $sanitizer->events([
    'title' => 'Мероприятия',
    'subtitle' => 'Календарь',
    'items' => [
        ['date' => '1 января', 'title' => 'Новый год', 'description' => 'Праздник', 'photo' => ''],
    ],
]);
assert_test(!empty($events['items'][0]['photo']), 'events: пустое фото заменяется на дефолтное');
assert_str('Новый год', $events['items'][0]['title'], 'events: название сохраняется');

$events2 = $sanitizer->events([
    'title' => '', 'subtitle' => '',
    'items' => [
        ['date' => '', 'title' => '', 'description' => '', 'photo' => ''],
    ],
]);
assert_test(empty($events2['items']), 'events: полностью пустая строка удаляется');

$events3 = $sanitizer->events([
    'title' => '', 'subtitle' => '',
    'items' => [
        ['date' => '1 января', 'title' => 'Тест', 'description' => 'Тест', 'photo' => 'assets/images/nonexistent.webp'],
    ],
]);
assert_test(!empty($events3['items'][0]['photo']), 'events: несуществующее фото заменяется на дефолтное');

// ======================== PRICING ========================
echo "\n--- pricing ---\n";

$pricing = $sanitizer->pricing([
    'title' => '', 'subtitle' => '', 'note' => '',
    'plans' => [
        ['name' => '', 'price' => '', 'period' => '', 'description' => '', 'features' => '', 'highlight' => ''],
    ],
]);
assert_test(empty($pricing['plans']), 'pricing: полностью пустой тариф удаляется');

$pricing2 = $sanitizer->pricing([
    'title' => '', 'subtitle' => '', 'note' => '',
    'plans' => [
        ['name' => 'Тест', 'price' => '', 'period' => '', 'description' => '', 'features' => '', 'highlight' => ''],
    ],
]);
assert_test(count($pricing2['plans']) === 1, 'pricing: тариф с именем сохраняется');
assert_str('Тест', $pricing2['plans'][0]['name'], 'pricing: имя тарифа сохранено');

$pricing3 = $sanitizer->pricing([
    'title' => '', 'subtitle' => '', 'note' => '',
    'plans' => [
        ['name' => 'Тест', 'price' => '100', 'period' => '', 'description' => '', 'features' => '', 'highlight' => ''],
    ],
]);
assert_test(is_array($pricing3['plans'][0]['features']), 'pricing: features — массив');
assert_test(empty($pricing3['plans'][0]['features']), 'pricing: пустые features — пустой массив');

$pricing4 = $sanitizer->pricing([
    'title' => '', 'subtitle' => '', 'note' => '',
    'plans' => [
        ['name' => 'Группа полного дня', 'tag' => 'General', 'price' => '39 500', 'period' => 'в месяц', 'description' => 'с 7:30 до 19:30', 'features' => '', 'highlight' => ''],
    ],
]);
assert_str('General', $pricing4['plans'][0]['tag'], 'pricing: дополнение к названию сохраняется');
assert_str('Группа полного дня', $pricing4['plans'][0]['name'], 'pricing: название без дополнения');

$pricing5 = $sanitizer->pricing([
    'title' => '', 'subtitle' => '', 'note' => '',
    'plans' => [
        ['name' => '', 'tag' => 'Start', 'price' => '', 'period' => '', 'description' => '', 'features' => '', 'highlight' => ''],
    ],
]);
assert_test(empty($pricing5['plans']), 'pricing: строка только с дополнением удаляется');

// ======================== CONTACTS ========================
echo "\n--- contacts ---\n";

$contacts = $sanitizer->contacts([
    'phone' => '+7 123', 'email' => 'a@b.c', 'address' => 'Москва',
    'hours' => '9-18', 'note' => 'Улица',
]);
assert_str('+7 123', $contacts['phone'], 'contacts: телефон');
assert_str('a@b.c', $contacts['email'], 'contacts: почта');

$contacts2 = $sanitizer->contacts([
    'phone' => '', 'email' => '', 'address' => '',
    'hours' => '', 'note' => '',
]);
assert_str('', $contacts2['phone'], 'contacts: пустой телефон');

// ======================== BRAND ========================
echo "\n--- brand ---\n";

$brand = $sanitizer->section('brand', ['logo' => 'assets/images/staff-1.webp']);
assert_str('assets/images/staff-1.webp', $brand['logo'], 'brand: валидный логотип сохраняется');

$brand2 = $sanitizer->brand(['logo' => 'assets/images/nope.webp']);
assert_str('assets/images/logo.webp', $brand2['logo'], 'brand: битый путь заменяется на стандартный логотип');

$brandDefault = Defaults::all()['brand']['logo'];
assert_test($brandDefault !== '', 'brand: логотип есть в дефолтах');
assert_test($photos->resolve($brandDefault) !== '', 'brand: файл логотипа существует на диске');

// ======================== КАРКАС ========================
echo "\n--- framework ---\n";

assert_test(is_dir(Config::root() . '/src'), 'config: корень проекта определяется верно');
assert_test((bool)preg_match('/^r\d+_[a-z0-9]+$/', Fields::rowId()), 'fields: rowId подходит под маску из admin.js');
assert_str('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', e('<b>"x"</b>'), 'helpers: e() экранирует разметку и кавычки');
assert_str('tel:+70000000000', tel_href('+7 (000) 000-00-00'), 'helpers: tel_href оставляет цифры');

// Битый JSON не должен превращаться в дефолты при сохранении
$brokenFile = sys_get_temp_dir() . '/kaktus-broken-' . bin2hex(random_bytes(4)) . '.json';
file_put_contents($brokenFile, '{"home": ');
$brokenRepo = new Repository($brokenFile);
assert_test($brokenRepo->read()['home']['heroTitle'] !== '', 'repository: битый JSON читается как дефолты');
assert_test($brokenRepo->writeSection('contacts', ['phone' => '1']) === false, 'repository: битый JSON не перезаписывается');
@unlink($brokenFile);

// Нормальное сохранение раздела
$okFile = sys_get_temp_dir() . '/kaktus-ok-' . bin2hex(random_bytes(4)) . '.json';
$okRepo = new Repository($okFile);
$ok = $okRepo->writeSection('contacts', ['phone' => '+7 000', 'email' => 'a@b.c', 'address' => '', 'hours' => '', 'note' => '']);
$saved = is_file($okFile) ? json_decode((string)file_get_contents($okFile), true) : null;
assert_test($ok === true, 'repository: раздел записывается');
assert_str('+7 000', is_array($saved) ? (string)$saved['contacts']['phone'] : '', 'repository: записанное значение читается');
@unlink($okFile);

// ======================== DEFAULT CONTENT ========================
echo "\n--- default_content ---\n";

$default = Defaults::all();
assert_test(isset($default['home']), 'default: есть раздел home');
assert_test(isset($default['staff']), 'default: есть раздел staff');
assert_test(isset($default['events']), 'default: есть раздел events');
assert_test(isset($default['pricing']), 'default: есть раздел pricing');
assert_test(isset($default['contacts']), 'default: есть раздел contacts');
assert_test(count($default['staff']['members']) > 0, 'default: staff.members не пуст');
assert_test(count($default['home']['gallery']) > 0, 'default: home.gallery не пуст');
assert_test(count($default['events']['items']) > 0, 'default: events.items не пуст');
assert_test(count($default['pricing']['plans']) > 0, 'default: pricing.plans не пуст');
assert_test(count($default['home']['stats']) === 3, 'default: цифры на главной без режима работы (он берётся из контактов)');

$startPlan = null;
foreach ($default['pricing']['plans'] as $plan) {
    if (($plan['tag'] ?? '') === 'Start' && strpos($plan['name'], 'полного') !== false) {
        $startPlan = $plan;
    }
}
assert_test($startPlan !== null, 'default: тариф «Группа полного дня Start» есть');
assert_test($startPlan !== null && $startPlan['highlight'], 'default: Start — выбор родителей');

// ======================== ИТОГО ========================
echo "\n=== Итого: ✓ $passed  ✗ $failed ===\n";
exit($failed > 0 ? 1 : 0);
