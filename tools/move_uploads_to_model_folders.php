<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes.php';

$pdo = db();
$models = load_store()['models'] ?? [];

$allPathsByModel = [];
foreach ($models as $model) {
    $id = (int) $model['id'];
    foreach (model_file_paths($model) as $path) {
        $allPathsByModel[$path] = $id;
    }
}

$updates = [];
$uploadRoot = realpath(UPLOAD_DIR);
if ($uploadRoot === false) {
    throw new RuntimeException('Upload directory does not exist.');
}

foreach ($allPathsByModel as $oldPath => $modelId) {
    if (!str_starts_with($oldPath, 'uploads/')) {
        continue;
    }
    if (str_starts_with($oldPath, 'uploads/models/' . $modelId . '/')) {
        continue;
    }

    $relative = substr($oldPath, 8);
    if ($relative === '' || str_contains($relative, '..')) {
        continue;
    }

    $source = UPLOAD_DIR . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (!is_file($source)) {
        continue;
    }

    $targetDir = UPLOAD_DIR . '/models/' . $modelId;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $baseName = basename($oldPath);
    $target = $targetDir . '/' . $baseName;
    $pathInfo = pathinfo($baseName);
    while (file_exists($target)) {
        $baseName = ($pathInfo['filename'] ?? 'file') . '_' . bin2hex(random_bytes(4)) . (isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '');
        $target = $targetDir . '/' . $baseName;
    }

    rename($source, $target);
    $updates[$oldPath] = 'uploads/models/' . $modelId . '/' . $baseName;
}

$pdo->beginTransaction();
try {
    foreach ($updates as $oldPath => $newPath) {
        $stmt = $pdo->prepare('UPDATE today_models SET profile_image = ? WHERE profile_image = ?');
        $stmt->execute([$newPath, $oldPath]);

        $stmt = $pdo->prepare('UPDATE today_model_images SET path = ? WHERE path = ?');
        $stmt->execute([$newPath, $oldPath]);

        $stmt = $pdo->prepare('UPDATE today_files SET path = ?, stored_name = ? WHERE path = ?');
        $stmt->execute([$newPath, basename($newPath), $oldPath]);
    }

    $rows = $pdo->query('SELECT id FROM today_models ORDER BY sort_order, id')->fetchAll();
    $order = 1;
    $stmt = $pdo->prepare('UPDATE today_models SET sort_order = ? WHERE id = ?');
    foreach ($rows as $row) {
        $stmt->execute([$order++, (int) $row['id']]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

echo 'Moved ' . count($updates) . " files into model folders.\n";
echo 'Normalized ' . count($models) . " model sort orders.\n";
