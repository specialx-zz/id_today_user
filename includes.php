<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Seoul');

const UPLOAD_DIR = __DIR__ . '/uploads';

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect_to(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config/database.php';
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function load_store(): array
{
    $pdo = db();
    $categories = [];

    foreach ($pdo->query('SELECT id, name FROM today_categories ORDER BY sort_order, id') as $category) {
        $categories[$category['name']] = [];
    }

    $options = $pdo->query(
        'SELECT c.name AS category_name, o.name
         FROM today_surgery_options o
         JOIN today_categories c ON c.id = o.category_id
         ORDER BY c.sort_order, c.id, o.sort_order, o.id'
    );
    foreach ($options as $option) {
        $categories[$option['category_name']][] = $option['name'];
    }

    $models = $pdo->query(
        'SELECT id, slug, name, status, gallery_effect, sort_order, contract_start, contract_end,
                profile_image, deleted, created_at, updated_at
         FROM today_models
         ORDER BY sort_order, id'
    )->fetchAll();

    $surgeriesByModel = [];
    foreach ($pdo->query('SELECT model_id, category_name, name FROM today_model_surgeries ORDER BY model_id, sort_order, id') as $surgery) {
        $surgeriesByModel[(int) $surgery['model_id']][] = [
            'category' => $surgery['category_name'],
            'name' => $surgery['name'],
        ];
    }

    $imagesByModel = [];
    foreach ($pdo->query('SELECT model_id, label, path FROM today_model_images ORDER BY model_id, sort_order, id') as $image) {
        $imagesByModel[(int) $image['model_id']][] = [
            'label' => $image['label'],
            'path' => $image['path'],
        ];
    }

    $maxId = 0;
    foreach ($models as &$model) {
        $model['id'] = (int) $model['id'];
        $model['sort_order'] = (int) $model['sort_order'];
        $model['deleted'] = (bool) $model['deleted'];
        $model['surgeries'] = $surgeriesByModel[$model['id']] ?? [];
        $model['images'] = $imagesByModel[$model['id']] ?? [];
        $maxId = max($maxId, $model['id']);
    }
    unset($model);

    return ['next_id' => $maxId + 1, 'categories' => $categories, 'models' => $models];
}

function save_store(array $store): void
{
    $pdo = db();
    normalize_model_sort_order($store['models']);
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM today_model_images');
        $pdo->exec('DELETE FROM today_model_surgeries');
        $pdo->exec('DELETE FROM today_models');
        $pdo->exec('DELETE FROM today_surgery_options');
        $pdo->exec('DELETE FROM today_categories');

        $categoryIds = [];
        $insertCategory = $pdo->prepare('INSERT INTO today_categories (name, sort_order) VALUES (?, ?)');
        $insertOption = $pdo->prepare('INSERT INTO today_surgery_options (category_id, name, sort_order) VALUES (?, ?, ?)');
        $categoryOrder = 1;
        foreach (($store['categories'] ?? []) as $categoryName => $items) {
            $insertCategory->execute([(string) $categoryName, $categoryOrder++]);
            $categoryId = (int) $pdo->lastInsertId();
            $categoryIds[(string) $categoryName] = $categoryId;
            $optionOrder = 1;
            foreach ((array) $items as $item) {
                $insertOption->execute([$categoryId, (string) $item, $optionOrder++]);
            }
        }

        $insertModel = $pdo->prepare(
            'INSERT INTO today_models
             (id, slug, name, status, gallery_effect, sort_order, contract_start, contract_end,
              profile_file_id, profile_image, deleted, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertSurgery = $pdo->prepare(
            'INSERT INTO today_model_surgeries (model_id, category_id, category_name, name, sort_order)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insertImage = $pdo->prepare(
            'INSERT INTO today_model_images (model_id, file_id, label, path, sort_order)
             VALUES (?, ?, ?, ?, ?)'
        );

        foreach (($store['models'] ?? []) as $model) {
            $id = (int) ($model['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $profilePath = (string) ($model['profile_image'] ?? '');
            $insertModel->execute([
                $id,
                (string) ($model['slug'] ?? make_slug((string) ($model['name'] ?? ''), $id)),
                (string) ($model['name'] ?? ''),
                ((string) ($model['status'] ?? 'open') === 'open') ? 'open' : 'hidden',
                gallery_effect_value($model),
                (int) ($model['sort_order'] ?? 0),
                valid_date((string) ($model['contract_start'] ?? '')) ?: date('Y-m-d'),
                valid_date((string) ($model['contract_end'] ?? '')) ?: date('Y-m-d'),
                db_register_file_path($profilePath, 'profile'),
                $profilePath,
                !empty($model['deleted']) ? 1 : 0,
                valid_datetime((string) ($model['created_at'] ?? '')) ?: date('Y-m-d H:i:s'),
                valid_datetime((string) ($model['updated_at'] ?? '')) ?: date('Y-m-d H:i:s'),
            ]);

            $surgeryOrder = 1;
            foreach ((array) ($model['surgeries'] ?? []) as $surgery) {
                $categoryName = (string) ($surgery['category'] ?? '');
                $name = trim((string) ($surgery['name'] ?? ''));
                if ($categoryName === '' || $name === '') {
                    continue;
                }
                $insertSurgery->execute([$id, $categoryIds[$categoryName] ?? null, $categoryName, $name, $surgeryOrder++]);
            }

            $imageOrder = 1;
            foreach ((array) ($model['images'] ?? []) as $image) {
                $path = (string) ($image['path'] ?? '');
                if ($path === '') {
                    continue;
                }
                $insertImage->execute([$id, db_register_file_path($path, 'gallery'), (string) ($image['label'] ?? ''), $path, $imageOrder++]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function valid_date(string $date): ?string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date ? $date : null;
}

function valid_datetime(string $datetime): ?string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $datetime);
    return $dt && $dt->format('Y-m-d H:i:s') === $datetime ? $datetime : null;
}

function public_url(string $path): string
{
    return '/' . ltrim($path, '/');
}

function normalize_model_sort_order(?array &$models): void
{
    if (!is_array($models)) {
        $models = [];
        return;
    }

    usort($models, fn (array $a, array $b) => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)) ?: ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
    $order = 1;
    foreach ($models as &$model) {
        $model['sort_order'] = $order++;
    }
    unset($model);
}

function model_status(array $model): string
{
    if (!empty($model['deleted'])) {
        return 'deleted';
    }
    if (($model['status'] ?? 'open') !== 'open') {
        return 'hidden';
    }

    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul')))->format('Y-m-d');
    if (($model['contract_start'] ?? '') > $today || ($model['contract_end'] ?? '') < $today) {
        return 'expired';
    }
    return 'open';
}

function is_model_public(array $model): bool
{
    return model_status($model) === 'open';
}

function sort_models(array $models): array
{
    usort($models, fn (array $a, array $b) => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));
    return $models;
}

function visible_models(array $models): array
{
    return sort_models(array_values(array_filter($models, 'is_model_public')));
}

function find_model(array $models, int $id): ?array
{
    foreach ($models as $model) {
        if ((int) $model['id'] === $id) {
            return $model;
        }
    }
    return null;
}

function find_model_by_slug(array $models, string $slug): ?array
{
    foreach ($models as $model) {
        if (($model['slug'] ?? '') === $slug) {
            return $model;
        }
    }
    return null;
}

function surgery_tags(array $model): string
{
    $tags = array_map(fn (array $item) => '#' . ($item['name'] ?? ''), $model['surgeries'] ?? []);
    return trim(implode(' ', array_filter($tags)));
}

function selected_surgery_names(array $model): array
{
    return array_values(array_map(fn (array $item) => $item['name'] ?? '', $model['surgeries'] ?? []));
}

function selected_categories(array $model): array
{
    return array_values(array_unique(array_map(fn (array $item) => $item['category'] ?? '', $model['surgeries'] ?? [])));
}

function gallery_effect_options(): array
{
    return [
        'slide' => '슬라이드',
        'fade' => '페이드',
        'cube' => '큐브',
        'flip' => '플립',
        'creative' => '크리에이티브',
    ];
}

function gallery_effect_value(array $model): string
{
    $effect = (string) ($model['gallery_effect'] ?? 'slide');
    $legacyMap = [
        'default' => 'slide',
        'slide-left' => 'slide',
        'slide-right' => 'slide',
        'slide-up' => 'creative',
        'slide-down' => 'creative',
        'zoom' => 'creative',
        'blur' => 'fade',
        'coverflow' => 'creative',
    ];
    $effect = $legacyMap[$effect] ?? $effect;
    return array_key_exists($effect, gallery_effect_options()) ? $effect : 'slide';
}

function make_slug(string $text, int $fallbackId): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9가-힣]+/u', '-', $slug) ?: '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'today-model-' . $fallbackId;
}

function upload_file(string $field, ?string $currentPath = null, ?int $modelId = null): ?string
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $currentPath;
    }
    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $currentPath;
    }

    $tmp = (string) $_FILES[$field]['tmp_name'];
    $originalName = (string) ($_FILES[$field]['name'] ?? 'upload');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        return $currentPath;
    }

    $targetDir = UPLOAD_DIR;
    $publicPrefix = 'uploads';
    if ($modelId !== null && $modelId > 0) {
        $targetDir .= '/models/' . $modelId;
        $publicPrefix .= '/models/' . $modelId;
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    do {
        $fileName = date('YmdHis') . '_' . str_replace('.', '', sprintf('%.6F', microtime(true))) . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $target = $targetDir . '/' . $fileName;
    } while (file_exists($target));

    if (!move_uploaded_file($tmp, $target)) {
        return $currentPath;
    }

    $path = $publicPrefix . '/' . $fileName;
    db_register_file_path($path, str_contains($field, 'profile') ? 'profile' : 'gallery', $originalName, $target);
    return $path;
}

function db_register_file_path(string $path, string $kind = 'image', string $originalName = '', ?string $fullPath = null): ?int
{
    if ($path === '') {
        return null;
    }

    $fullPath ??= str_starts_with($path, 'uploads/') ? UPLOAD_DIR . '/' . substr($path, 8) : null;
    $storedName = basename($path);
    $originalName = $originalName !== '' ? $originalName : $storedName;
    $mime = '';
    $size = 0;
    $width = null;
    $height = null;

    if ($fullPath && is_file($fullPath)) {
        $size = (int) filesize($fullPath);
        $info = @getimagesize($fullPath);
        if (is_array($info)) {
            $width = (int) $info[0];
            $height = (int) $info[1];
            $mime = (string) ($info['mime'] ?? '');
        }
    }

    $stmt = db()->prepare(
        'INSERT INTO today_files (kind, original_name, stored_name, path, mime_type, size_bytes, width, height)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            kind = VALUES(kind),
            original_name = IF(VALUES(original_name) <> "", VALUES(original_name), original_name),
            stored_name = VALUES(stored_name),
            mime_type = VALUES(mime_type),
            size_bytes = VALUES(size_bytes),
            width = VALUES(width),
            height = VALUES(height)'
    );
    $stmt->execute([$kind, $originalName, $storedName, $path, $mime, $size, $width, $height]);

    $id = (int) db()->lastInsertId();
    if ($id > 0) {
        return $id;
    }

    $select = db()->prepare('SELECT id FROM today_files WHERE path = ?');
    $select->execute([$path]);
    $fileId = $select->fetchColumn();
    return $fileId ? (int) $fileId : null;
}

function model_file_paths(array $model): array
{
    $paths = [];
    if (!empty($model['profile_image'])) {
        $paths[] = (string) $model['profile_image'];
    }
    foreach ((array) ($model['images'] ?? []) as $image) {
        if (!empty($image['path'])) {
            $paths[] = (string) $image['path'];
        }
    }
    return array_values(array_unique($paths));
}

function cleanup_unreferenced_files(array $paths): void
{
    $paths = array_values(array_unique(array_filter(array_map('strval', $paths))));
    if (!$paths) {
        return;
    }

    $pdo = db();
    $profileStmt = $pdo->prepare('SELECT COUNT(*) FROM today_models WHERE profile_image = ?');
    $imageStmt = $pdo->prepare('SELECT COUNT(*) FROM today_model_images WHERE path = ?');
    $deleteStmt = $pdo->prepare('DELETE FROM today_files WHERE path = ?');
    $uploadRoot = realpath(UPLOAD_DIR);

    foreach ($paths as $path) {
        $profileStmt->execute([$path]);
        $profileCount = (int) $profileStmt->fetchColumn();
        $imageStmt->execute([$path]);
        $imageCount = (int) $imageStmt->fetchColumn();
        if (($profileCount + $imageCount) > 0) {
            continue;
        }

        $deleteStmt->execute([$path]);
        if ($uploadRoot === false || !str_starts_with($path, 'uploads/')) {
            continue;
        }

        $relative = substr($path, 8);
        if ($relative === '' || str_contains($relative, '..')) {
            continue;
        }

        $filePath = UPLOAD_DIR . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $realFile = realpath($filePath);
        if ($realFile !== false && str_starts_with($realFile, $uploadRoot) && is_file($realFile)) {
            $parentDir = dirname($realFile);
            unlink($realFile);
            cleanup_empty_upload_model_dir($parentDir, $uploadRoot);
        }
    }
}

function cleanup_empty_upload_model_dir(string $dir, string $uploadRoot): void
{
    $modelsRoot = $uploadRoot . DIRECTORY_SEPARATOR . 'models';
    if (!is_dir($dir) || !str_starts_with($dir, $modelsRoot . DIRECTORY_SEPARATOR)) {
        return;
    }

    $items = scandir($dir);
    if ($items !== false && count(array_diff($items, ['.', '..'])) === 0) {
        rmdir($dir);
    }
}

function render_gallery_card(array $model): void
{
    $images = array_slice($model['images'] ?? [], 0, 5);
    if (!$images) {
        return;
    }
    ?>
    <article class="today-card" data-gallery data-gallery-effect="<?= h(gallery_effect_value($model)) ?>">
        <header class="today-card__head">
            <img class="today-card__profile" src="<?= h(public_url($model['profile_image'] ?? '')) ?>" alt="<?= h($model['name'] ?? '') ?> 프로필">
            <div>
                <h2><?= h($model['name'] ?? '') ?></h2>
                <p><?= h(surgery_tags($model)) ?></p>
            </div>
        </header>
        <div class="today-gallery">
            <figure class="today-gallery__main swiper" data-gallery-main>
                <div class="swiper-wrapper">
                    <?php foreach ($images as $image): ?>
                        <div class="swiper-slide">
                            <img src="<?= h(public_url($image['path'] ?? '')) ?>" alt="<?= h(($model['name'] ?? '') . ' ' . ($image['label'] ?? '이미지')) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            </figure>
            <div class="today-gallery__thumbs">
                <?php foreach ($images as $index => $image): ?>
                    <button type="button" class="today-thumb<?= $index === 0 ? ' is-active' : '' ?>" data-gallery-thumb data-slide-index="<?= $index ?>" aria-label="<?= h(($image['label'] ?? '이미지') . ' 크게 보기') ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                        <img src="<?= h(public_url($image['path'] ?? '')) ?>" alt="">
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </article>
    <?php
}

function status_label(string $status): string
{
    return match ($status) {
        'open' => '오픈',
        'expired' => '만료',
        'hidden' => '숨김',
        default => '삭제',
    };
}
