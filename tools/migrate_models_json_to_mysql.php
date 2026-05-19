<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$config = require $root . '/config/database.php';
$jsonPath = $argv[1] ?? ($root . '/data/models.production.json');

if (!is_file($jsonPath)) {
    fwrite(STDERR, "JSON file not found: {$jsonPath}\n");
    exit(1);
}

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], $config['port'], $config['charset']),
    $config['username'],
    $config['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $config['database']);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$dbName}`");

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (['today_set_models', 'today_sets', 'today_model_images', 'today_model_surgeries', 'today_models', 'today_surgery_options', 'today_categories', 'today_files'] as $table) {
    $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$schema = file_get_contents($root . '/database/schema.sql');
foreach (array_filter(array_map('trim', explode(';', (string) $schema))) as $statement) {
    $pdo->exec($statement);
}

$json = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($jsonPath));
$store = json_decode((string) $json, true, flags: JSON_THROW_ON_ERROR);

$uploadRoot = $root . '/uploads';

$pdo->beginTransaction();
try {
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

    $fileIds = [];
    $registerFile = function (string $path, string $kind) use ($pdo, $uploadRoot, &$fileIds): ?int {
        if ($path === '') {
            return null;
        }
        if (isset($fileIds[$path])) {
            return $fileIds[$path];
        }

        $basename = basename($path);
        $fullPath = str_starts_with($path, 'uploads/')
            ? $uploadRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($path, 8))
            : '';
        $mime = '';
        $size = 0;
        $width = null;
        $height = null;
        if ($fullPath !== '' && is_file($fullPath)) {
            $size = (int) filesize($fullPath);
            $info = @getimagesize($fullPath);
            if (is_array($info)) {
                $width = (int) $info[0];
                $height = (int) $info[1];
                $mime = (string) ($info['mime'] ?? '');
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO today_files (kind, original_name, stored_name, path, mime_type, size_bytes, width, height)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$kind, $basename, $basename, $path, $mime, $size, $width, $height]);
        return $fileIds[$path] = (int) $pdo->lastInsertId();
    };

    $insertModel = $pdo->prepare(
        'INSERT INTO today_models
         (id, slug, name, status, gallery_effect, sort_order, contract_start, contract_end, profile_file_id, profile_image, deleted, created_at, updated_at)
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

    $models = $store['models'] ?? [];
    usort($models, fn (array $a, array $b) => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)) ?: ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
    $normalizedSortOrder = 1;

    foreach ($models as $model) {
        $profilePath = (string) ($model['profile_image'] ?? '');
        $profileFileId = $registerFile($profilePath, 'profile');
        $effect = (string) ($model['gallery_effect'] ?? 'slide');
        $effect = in_array($effect, ['slide', 'fade', 'cube', 'flip', 'creative'], true) ? $effect : 'slide';

        $insertModel->execute([
            (int) $model['id'],
            (string) ($model['slug'] ?? ('today-model-' . (int) $model['id'])),
            (string) ($model['name'] ?? ''),
            ((string) ($model['status'] ?? 'open') === 'open') ? 'open' : 'hidden',
            $effect,
            $normalizedSortOrder++,
            (string) ($model['contract_start'] ?? date('Y-m-d')),
            (string) ($model['contract_end'] ?? date('Y-m-d')),
            $profileFileId,
            $profilePath,
            !empty($model['deleted']) ? 1 : 0,
            (string) ($model['created_at'] ?? date('Y-m-d H:i:s')),
            (string) ($model['updated_at'] ?? date('Y-m-d H:i:s')),
        ]);

        $surgeryOrder = 1;
        foreach ((array) ($model['surgeries'] ?? []) as $surgery) {
            $categoryName = (string) ($surgery['category'] ?? '');
            $insertSurgery->execute([
                (int) $model['id'],
                $categoryIds[$categoryName] ?? null,
                $categoryName,
                (string) ($surgery['name'] ?? ''),
                $surgeryOrder++,
            ]);
        }

        $imageOrder = 1;
        foreach ((array) ($model['images'] ?? []) as $image) {
            $path = (string) ($image['path'] ?? '');
            if ($path === '') {
                continue;
            }
            $insertImage->execute([
                (int) $model['id'],
                $registerFile($path, 'gallery'),
                (string) ($image['label'] ?? ''),
                $path,
                $imageOrder++,
            ]);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

$modelCount = count($store['models'] ?? []);
$fileCount = (int) $pdo->query('SELECT COUNT(*) FROM today_files')->fetchColumn();
echo "Migrated {$modelCount} models and {$fileCount} files into {$dbName}.\n";
