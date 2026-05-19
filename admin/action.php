<?php
require __DIR__ . '/../includes.php';

$store = load_store();
$models = $store['models'] ?? [];
$action = $_POST['action'] ?? '';

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $deletedPaths = [];
    foreach ($models as $model) {
        if ((int) $model['id'] === $id) {
            $deletedPaths = model_file_paths($model);
            break;
        }
    }
    $store['models'] = array_values(array_filter($models, fn (array $model): bool => (int) $model['id'] !== $id));
    save_store($store);
    cleanup_unreferenced_files($deletedPaths);
    redirect_to('/admin/today_models.php');
}

if ($action === 'sort') {
    $order = array_filter(array_map('intval', explode(',', (string) ($_POST['order'] ?? ''))));
    if ($order) {
        foreach ($models as &$model) {
            $position = array_search((int) $model['id'], $order, true);
            if ($position !== false) {
                $model['sort_order'] = $position + 1;
            }
        }
        unset($model);
        $store['models'] = $models;
        save_store($store);
    }
    redirect_to('/admin/today_models.php');
}

redirect_to('/admin/today_models.php');
