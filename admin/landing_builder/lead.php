<?php
require __DIR__ . '/_lib.php';

header('Content-Type: application/json; charset=utf-8');

$store = lb_load_store();
$name = trim((string) ($_POST['name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$choices = $_POST['choices'] ?? [];
$choices = is_array($choices) ? array_values(array_map('strval', $choices)) : [];

if ($name === '') {
    echo json_encode(['result' => false, 'message' => '이름을 입력해주세요.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($phone === '') {
    echo json_encode(['result' => false, 'message' => '전화번호를 입력해주세요.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$choices) {
    echo json_encode(['result' => false, 'message' => '시술 항목을 선택해주세요.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_POST['agree_privacy'] ?? '') !== 'Y') {
    echo json_encode(['result' => false, 'message' => '개인정보 수집 및 이용에 동의해주세요.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$digits = preg_replace('/\D+/', '', $phone) ?: '';
$lead = [
    'id' => date('YmdHis') . '_' . bin2hex(random_bytes(3)),
    'created_at' => date('Y-m-d H:i:s'),
    'page_id' => (int) ($_POST['page_id'] ?? 0),
    'slug' => (string) ($_POST['slug'] ?? ''),
    'name' => $name,
    'phone' => $phone,
    'mobile1' => substr($digits, 0, 3),
    'mobile2' => strlen($digits) === 11 ? substr($digits, 3, 4) : substr($digits, 3, 3),
    'mobile3' => substr($digits, -4),
    'category' => (string) ($_POST['category'] ?? 'plusfriend'),
    'surgery' => (string) ($_POST['surgery'] ?? ''),
    'comment' => '시술항목:' . implode(' / ', $choices),
    'agreesms' => (($_POST['agree_marketing'] ?? '') === 'Y') ? 'Y' : 'N',
    'utm_source' => (string) ($_POST['utm_source'] ?? ''),
    'utm_medium' => (string) ($_POST['utm_medium'] ?? ''),
    'utm_campaign' => (string) ($_POST['utm_campaign'] ?? ''),
    'utm_content' => (string) ($_POST['utm_content'] ?? ''),
    'endpoint_mode' => 'local',
];

$store['leads'] ??= [];
$store['leads'][] = $lead;
lb_save_store($store);

echo json_encode(['result' => true, 'message' => '신청이 완료되었습니다.'], JSON_UNESCAPED_UNICODE);
