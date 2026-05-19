<?php
require __DIR__ . '/_lib.php';

$store = lb_load_store();
$id = (int) ($_GET['id'] ?? 0);
$page = $id ? lb_find_page($store['pages'] ?? [], $id) : lb_default_page();
$isEdit = $id > 0;
$json = json_encode($page['sections'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? '랜딩 수정' : '랜딩 등록' ?></title>
    <link rel="stylesheet" href="/assets/css/landing-builder.css?v=20260519a">
    <script src="/assets/js/landing-builder.js?v=20260519a" defer></script>
</head>
<body class="lb-admin lb-editor-page">
<aside class="lb-sidebar">
    <strong>아이디 랜딩</strong>
    <a href="/admin/today_models.php">오늘의성형</a>
    <a href="/admin/landing_builder/" class="is-active">랜딩 빌더</a>
</aside>

<main class="lb-main">
    <header class="lb-topbar">
        <div>
            <p>Landing Builder</p>
            <h1><?= $isEdit ? '랜딩 수정' : '랜딩 새로 만들기' ?></h1>
        </div>
        <div class="lb-top-actions">
            <?php if ($isEdit && !empty($page['slug'])): ?>
                <a class="lb-secondary" href="/landing.php?slug=<?= lb_h($page['slug']) ?>" target="_blank" rel="noopener">랜딩 보기</a>
            <?php endif; ?>
            <a class="lb-secondary" href="/admin/landing_builder/">목록</a>
        </div>
    </header>

    <form class="lb-editor" method="post" action="/admin/landing_builder/save.php" enctype="multipart/form-data" data-landing-builder>
        <input type="hidden" name="id" value="<?= lb_h($page['id'] ?? 0) ?>">
        <input type="hidden" name="builder_json" value="<?= lb_h($json) ?>" data-builder-json>

        <section class="lb-settings">
            <label>랜딩명
                <input type="text" name="title" value="<?= lb_h($page['title'] ?? '') ?>" required>
            </label>
            <label>URL 슬러그
                <input type="text" name="slug" value="<?= lb_h($page['slug'] ?? '') ?>" placeholder="비우면 자동 생성">
            </label>
            <label>상태
                <select name="status">
                    <option value="draft" <?= ($page['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>초안</option>
                    <option value="open" <?= ($page['status'] ?? '') === 'open' ? 'selected' : '' ?>>오픈</option>
                    <option value="hidden" <?= ($page['status'] ?? '') === 'hidden' ? 'selected' : '' ?>>숨김</option>
                </select>
            </label>
            <label>접수 분류
                <input type="text" name="category" value="<?= lb_h($page['campaign']['category'] ?? 'plusfriend') ?>">
            </label>
            <label>이벤트명 / surgery
                <input type="text" name="surgery" value="<?= lb_h($page['campaign']['surgery'] ?? '') ?>">
            </label>
            <label>utm_source
                <input type="text" name="utm_source" value="<?= lb_h($page['campaign']['utm_source'] ?? 'kakaoplusfriend') ?>">
            </label>
            <label>utm_medium
                <input type="text" name="utm_medium" value="<?= lb_h($page['campaign']['utm_medium'] ?? 'message') ?>">
            </label>
            <label>utm_campaign
                <input type="text" name="utm_campaign" value="<?= lb_h($page['campaign']['utm_campaign'] ?? 'skin_sinsa_250420') ?>">
            </label>
            <label>utm_content
                <input type="text" name="utm_content" value="<?= lb_h($page['campaign']['utm_content'] ?? '250420') ?>">
            </label>
        </section>

        <section class="lb-workbench">
            <div class="lb-canvas-panel">
                <div class="lb-toolbar">
                    <div class="lb-section-tabs" data-section-tabs></div>
                    <button type="button" data-add-section>섹션 추가</button>
                    <button type="button" data-remove-section>섹션 삭제</button>
                </div>
                <div class="lb-stage-wrap">
                    <div class="lb-stage" data-stage></div>
                </div>
            </div>

            <aside class="lb-inspector">
                <div class="lb-inspector-card">
                    <h2>섹션</h2>
                    <label>섹션명
                        <input type="text" data-section-name>
                    </label>
                    <label>높이(px)
                        <input type="number" min="320" max="5000" step="10" data-section-height>
                    </label>
                    <label>배경 이미지
                        <span class="lb-file-proxy" data-background-trigger>이미지 선택</span>
                    </label>
                    <div class="lb-bg-inputs" data-background-inputs>
                        <?php for ($i = 0; $i < 12; $i++): ?>
                            <input type="file" name="background_<?= $i ?>" accept="image/*" data-background-input="<?= $i ?>">
                        <?php endfor; ?>
                    </div>
                    <p class="lb-help">배경 이미지는 720px 폭 기준을 권장합니다. 높이는 이미지와 같은 값으로 맞추면 편합니다.</p>
                </div>

                <div class="lb-inspector-card">
                    <h2>컴포넌트 추가</h2>
                    <div class="lb-component-buttons">
                        <button type="button" data-add-component="text">텍스트</button>
                        <button type="button" data-add-component="choice">상품 체크박스</button>
                        <button type="button" data-add-component="name">이름 입력</button>
                        <button type="button" data-add-component="phone">전화번호 입력</button>
                        <button type="button" data-add-component="privacy">동의 체크</button>
                        <button type="button" data-add-component="submit">신청 버튼</button>
                        <button type="button" data-add-component="live">신청 현황</button>
                    </div>
                </div>

                <div class="lb-inspector-card" data-component-inspector>
                    <h2>선택 컴포넌트</h2>
                    <div class="lb-empty-mini">캔버스에서 컴포넌트를 선택하세요.</div>
                </div>
            </aside>
        </section>

        <div class="lb-form-actions">
            <button type="submit">저장</button>
            <a href="/admin/landing_builder/">취소</a>
        </div>
    </form>
</main>

<script type="application/json" data-initial-sections><?= $json ?: '[]' ?></script>
</body>
</html>
