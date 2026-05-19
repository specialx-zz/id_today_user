<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Seoul');

const LANDING_DATA_FILE = __DIR__ . '/../../data/landing_pages.json';
const LANDING_UPLOAD_DIR = __DIR__ . '/../../uploads/landing';

function lb_h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function lb_redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function lb_load_store(): array
{
    if (!file_exists(LANDING_DATA_FILE)) {
        return ['next_id' => 1, 'pages' => [], 'leads' => []];
    }

    $json = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents(LANDING_DATA_FILE));
    $data = json_decode((string) $json, true);
    if (!is_array($data)) {
        return ['next_id' => 1, 'pages' => [], 'leads' => []];
    }

    $data['next_id'] ??= 1;
    $data['pages'] ??= [];
    $data['leads'] ??= [];
    return $data;
}

function lb_save_store(array $store): void
{
    $dir = dirname(LANDING_DATA_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $json = json_encode($store, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    file_put_contents(LANDING_DATA_FILE, $json . PHP_EOL, LOCK_EX);
}

function lb_find_page(array $pages, int $id): ?array
{
    foreach ($pages as $page) {
        if ((int) ($page['id'] ?? 0) === $id) {
            return $page;
        }
    }

    return null;
}

function lb_find_page_by_slug(array $pages, string $slug): ?array
{
    foreach ($pages as $page) {
        if (($page['slug'] ?? '') === $slug) {
            return $page;
        }
    }

    return null;
}

function lb_slugify(string $text, int $fallbackId): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9가-힣_-]+/u', '-', $slug) ?: '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'landing-' . $fallbackId;
}

function lb_public_url(string $path): string
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }

    return '/' . ltrim($path, '/');
}

function lb_upload(string $field, string $current = ''): string
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $current;
    }

    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return $current;
    }

    $ext = strtolower(pathinfo((string) ($_FILES[$field]['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        return $current;
    }

    if (!is_dir(LANDING_UPLOAD_DIR)) {
        mkdir(LANDING_UPLOAD_DIR, 0775, true);
    }

    $filename = date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $target = LANDING_UPLOAD_DIR . '/' . $filename;
    if (!move_uploaded_file((string) $_FILES[$field]['tmp_name'], $target)) {
        return $current;
    }

    return 'uploads/landing/' . $filename;
}

function lb_default_page(): array
{
    return [
        'id' => 0,
        'title' => '5월 카카오 플친 이벤트',
        'slug' => '',
        'status' => 'draft',
        'campaign' => [
            'utm_source' => 'kakaoplusfriend',
            'utm_medium' => 'message',
            'utm_campaign' => 'skin_sinsa_250420',
            'utm_content' => '250420',
            'category' => 'plusfriend',
            'surgery' => '[플친]5월광고랜딩',
            'endpoint_mode' => 'local',
        ],
        'sections' => [
            [
                'id' => 'section_' . bin2hex(random_bytes(3)),
                'name' => '메인 비주얼',
                'background' => '',
                'height' => 900,
                'components' => [
                    [
                        'id' => 'comp_' . bin2hex(random_bytes(3)),
                        'type' => 'text',
                        'x' => 60,
                        'y' => 90,
                        'w' => 600,
                        'h' => 120,
                        'props' => [
                            'text' => "이벤트 타이틀",
                            'fontSize' => 48,
                            'color' => '#111111',
                            'align' => 'center',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'section_' . bin2hex(random_bytes(3)),
                'name' => '상품 선택',
                'background' => '',
                'height' => 760,
                'components' => [
                    [
                        'id' => 'comp_' . bin2hex(random_bytes(3)),
                        'type' => 'choice',
                        'x' => 36,
                        'y' => 80,
                        'w' => 648,
                        'h' => 132,
                        'props' => [
                            'eyebrow' => '탄력과 지방 정리까지 올킬 리프팅',
                            'title' => '온다 60kj',
                            'price' => '60만원',
                            'value' => '[피부과]온다60_60',
                            'badge' => 'best',
                        ],
                    ],
                    [
                        'id' => 'comp_' . bin2hex(random_bytes(3)),
                        'type' => 'choice',
                        'x' => 36,
                        'y' => 232,
                        'w' => 648,
                        'h' => 132,
                        'props' => [
                            'eyebrow' => '웃을 때 신경쓰이는 눈가 집중 관리',
                            'title' => '아이울쎄라 100샷',
                            'price' => '45만원',
                            'value' => '[피부과]아이울쎄라100_45',
                            'badge' => '',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'section_' . bin2hex(random_bytes(3)),
                'name' => '신청 폼',
                'background' => '',
                'height' => 620,
                'components' => [
                    ['id' => 'comp_' . bin2hex(random_bytes(3)), 'type' => 'name', 'x' => 70, 'y' => 90, 'w' => 580, 'h' => 58, 'props' => ['label' => '이름']],
                    ['id' => 'comp_' . bin2hex(random_bytes(3)), 'type' => 'phone', 'x' => 70, 'y' => 166, 'w' => 580, 'h' => 58, 'props' => ['label' => '전화번호']],
                    ['id' => 'comp_' . bin2hex(random_bytes(3)), 'type' => 'privacy', 'x' => 70, 'y' => 248, 'w' => 580, 'h' => 88, 'props' => ['label' => '개인정보 수집 및 이용에 동의[필수]']],
                    ['id' => 'comp_' . bin2hex(random_bytes(3)), 'type' => 'privacy', 'x' => 70, 'y' => 344, 'w' => 580, 'h' => 88, 'props' => ['label' => '맞춤형 서비스 정보수신 및 위탁에 대한 안내[필수]', 'name' => 'agree_marketing']],
                    ['id' => 'comp_' . bin2hex(random_bytes(3)), 'type' => 'submit', 'x' => 70, 'y' => 464, 'w' => 580, 'h' => 82, 'props' => ['text' => '선착순 혜택받기']],
                ],
            ],
        ],
    ];
}

function lb_component_label(string $type): string
{
    return match ($type) {
        'choice' => '상품 체크박스',
        'name' => '이름 입력',
        'phone' => '전화번호 입력',
        'privacy' => '동의 체크',
        'submit' => '신청 버튼',
        'live' => '신청 현황',
        default => '텍스트',
    };
}
