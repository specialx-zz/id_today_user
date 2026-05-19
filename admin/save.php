<?php
require __DIR__ . '/../includes.php';

$store = load_store();
$models = $store['models'] ?? [];
$id = (int) ($_POST['id'] ?? 0);
$now = date('Y-m-d H:i:s');
$existingIndex = null;
$existing = null;

foreach ($models as $index => $model) {
    if ((int) $model['id'] === $id) {
        $existingIndex = $index;
        $existing = $model;
        break;
    }
}

if (!$existing) {
    $id = (int) ($store['next_id'] ?? 1);
    $store['next_id'] = $id + 1;
    $existing = [
        'id' => $id,
        'sort_order' => count($models) + 1,
        'created_at' => $now,
        'deleted' => false,
        'images' => [],
    ];
}

$oldPaths = model_file_paths($existing);
$name = trim((string) ($_POST['name'] ?? ''));
$slug = trim((string) ($_POST['slug'] ?? ''));
$slug = $slug !== '' ? make_slug($slug, $id) : make_slug($name, $id);

$surgeries = [];
$categoryNames = array_keys($store['categories'] ?? []);
for ($i = 0; $i < 5; $i++) {
    $raw = (string) ($_POST['surgery_' . $i] ?? '');
    $postedCategory = trim((string) ($_POST['surgery_category_' . $i] ?? ''));
    $postedCategory = in_array($postedCategory, $categoryNames, true) ? $postedCategory : '';
    $custom = trim((string) ($_POST['surgery_custom_' . $i] ?? ''));
    if ($custom !== '') {
        $category = $postedCategory !== '' ? $postedCategory : (str_contains($raw, '|') ? explode('|', $raw, 2)[0] : '');
        if ($category === '') {
            continue;
        }
        $surgeries[] = ['category' => $category, 'name' => $custom];
        continue;
    }

    if ($raw === '' || !str_contains($raw, '|')) {
        continue;
    }
    [$category, $surgeryName] = explode('|', $raw, 2);
    if ($postedCategory !== '') {
        $category = $postedCategory;
    }
    $surgeries[] = ['category' => $category, 'name' => $surgeryName];
}

$profile = upload_file('profile_image', $_POST['current_profile'] ?? ($existing['profile_image'] ?? null), $id);
$galleryEffect = (string) ($_POST['gallery_effect'] ?? 'default');
$galleryEffect = array_key_exists($galleryEffect, gallery_effect_options()) ? $galleryEffect : 'default';
$labels = ['메인', '수술 전 1', '3개월', '수술 전 2', '6개월'];
$images = [];
$postedPaths = $_POST['image_path'] ?? [];
$postedKeys = $_POST['image_file_key'] ?? [];
for ($i = 0; $i < 5; $i++) {
    $currentPath = is_array($postedPaths) ? ($postedPaths[$i] ?? ($existing['images'][$i]['path'] ?? null)) : ($existing['images'][$i]['path'] ?? null);
    $fileKey = is_array($postedKeys) ? ($postedKeys[$i] ?? ('image_file_' . $i)) : ('image_file_' . $i);
    $path = upload_file((string) $fileKey, $currentPath, $id);
    if ($path) {
        $images[] = ['label' => $labels[$i], 'path' => $path];
    }
}

$saved = array_merge($existing, [
    'id' => $id,
    'name' => $name,
    'slug' => $slug,
    'status' => ($_POST['status'] ?? 'hidden') === 'open' ? 'open' : 'hidden',
    'gallery_effect' => $galleryEffect,
    'contract_start' => $_POST['contract_start'] ?? date('Y-m-d'),
    'contract_end' => $_POST['contract_end'] ?? date('Y-m-d'),
    'profile_image' => $profile ?: '',
    'surgeries' => $surgeries,
    'images' => $images,
    'updated_at' => $now,
]);

if ($existingIndex === null) {
    $models[] = $saved;
} else {
    $models[$existingIndex] = $saved;
}

$store['models'] = $models;
save_store($store);
$newPaths = model_file_paths($saved);
cleanup_unreferenced_files(array_values(array_diff($oldPaths, $newPaths)));
redirect_to('/admin/today_models.php');
