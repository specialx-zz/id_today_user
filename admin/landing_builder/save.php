<?php
require __DIR__ . '/_lib.php';

$store = lb_load_store();
$action = (string) ($_POST['action'] ?? 'save');
$id = (int) ($_POST['id'] ?? 0);

if ($action === 'delete') {
    $store['pages'] = array_values(array_filter($store['pages'] ?? [], fn (array $page): bool => (int) ($page['id'] ?? 0) !== $id));
    lb_save_store($store);
    lb_redirect('/admin/landing_builder/');
}

$sections = json_decode((string) ($_POST['builder_json'] ?? '[]'), true);
if (!is_array($sections)) {
    $sections = [];
}

foreach ($sections as $index => &$section) {
    $section['height'] = max(320, min(5000, (int) ($section['height'] ?? 900)));
    $section['background'] = lb_upload('background_' . $index, (string) ($section['background'] ?? ''));
    $section['components'] = array_values(array_filter($section['components'] ?? [], 'is_array'));
}
unset($section);

if ($id > 0) {
    $nextId = $id;
} else {
    $nextId = (int) ($store['next_id'] ?? 1);
    $store['next_id'] = $nextId + 1;
}

$title = trim((string) ($_POST['title'] ?? ''));
$slug = trim((string) ($_POST['slug'] ?? ''));
$slug = $slug !== '' ? lb_slugify($slug, $nextId) : lb_slugify($title, $nextId);

$page = [
    'id' => $nextId,
    'title' => $title !== '' ? $title : '랜딩 ' . $nextId,
    'slug' => $slug,
    'status' => in_array(($_POST['status'] ?? 'draft'), ['draft', 'open', 'hidden'], true) ? (string) $_POST['status'] : 'draft',
    'campaign' => [
        'utm_source' => trim((string) ($_POST['utm_source'] ?? 'kakaoplusfriend')),
        'utm_medium' => trim((string) ($_POST['utm_medium'] ?? 'message')),
        'utm_campaign' => trim((string) ($_POST['utm_campaign'] ?? 'skin_sinsa_250420')),
        'utm_content' => trim((string) ($_POST['utm_content'] ?? '250420')),
        'category' => trim((string) ($_POST['category'] ?? 'plusfriend')),
        'surgery' => trim((string) ($_POST['surgery'] ?? $title)),
        'endpoint_mode' => 'local',
    ],
    'sections' => array_values($sections),
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s'),
];

$pages = $store['pages'] ?? [];
$found = false;
foreach ($pages as &$existing) {
    if ((int) ($existing['id'] ?? 0) === $id && $id > 0) {
        $page['created_at'] = (string) ($existing['created_at'] ?? $page['created_at']);
        $existing = $page;
        $found = true;
        break;
    }
}
unset($existing);

if (!$found) {
    $pages[] = $page;
}

$store['pages'] = $pages;
lb_save_store($store);
lb_redirect('/admin/landing_builder/edit.php?id=' . $page['id'] . '&saved=1');
