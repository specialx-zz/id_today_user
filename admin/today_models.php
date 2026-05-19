<?php
require __DIR__ . '/../includes.php';
$store = load_store();
$models = sort_models($store['models'] ?? []);
$categories = $store['categories'] ?? [];
$activeTab = $_GET['tab'] ?? 'open';
$activeCategory = $_GET['category'] ?? '';
$perPage = (int) ($_GET['per_page'] ?? 10);
$perPage = in_array($perPage, [10, 20, 30], true) ? $perPage : 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

$filtered = array_values(array_filter($models, function (array $model) use ($activeTab, $activeCategory): bool {
    $storedStatus = $model['status'] ?? 'open';
    $matchesTab = $activeTab === 'hidden'
        ? (!empty($model['deleted']) || $storedStatus !== 'open')
        : (empty($model['deleted']) && $storedStatus === 'open');
    if (!$matchesTab) {
        return false;
    }
    if ($activeCategory === '') {
        return true;
    }
    return in_array($activeCategory, selected_categories($model), true);
}));
$total = count($filtered);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$pagedModels = array_slice($filtered, ($page - 1) * $perPage, $perPage);
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>오늘의 성형 관리</title>
    <link rel="stylesheet" href="/assets/css/today-surgery.css?v=20260519g">
    <script src="/assets/js/today-surgery.js?v=20260519g" defer></script>
</head>
<body class="admin-shell">
<aside class="admin-nav">
    <strong>아이디병원</strong>
    <a href="#">홈페이지</a>
    <a href="#">팝업관리</a>
    <a href="#">리얼셀피</a>
    <a href="/admin/today_models.php" class="is-active">오늘의성형</a>
    <a href="#">온라인상담</a>
    <a href="#">수술후기</a>
</aside>

<main class="admin-main">
    <header class="admin-top">
        <div>
            <p>Homepage Content</p>
            <h1>오늘의 성형 관리</h1>
        </div>
        <a class="primary-button" href="/admin/edit.php">+ 새로 추가</a>
    </header>

    <section class="admin-panel">
        <form class="admin-toolbar" method="get">
            <div class="admin-tabs">
                <a class="<?= $activeTab !== 'hidden' ? 'is-active' : '' ?>" href="/admin/today_models.php?tab=open&per_page=<?= h($perPage) ?>">오픈</a>
                <a class="<?= $activeTab === 'hidden' ? 'is-active' : '' ?>" href="/admin/today_models.php?tab=hidden&per_page=<?= h($perPage) ?>">숨김</a>
            </div>
            <div class="admin-filters">
                <?php foreach (array_keys($categories) as $category): ?>
                    <label>
                        <input type="radio" name="category" value="<?= h($category) ?>" <?= $activeCategory === $category ? 'checked' : '' ?> onchange="this.form.submit()">
                        <?= h($category) ?>
                    </label>
                <?php endforeach; ?>
                <label>
                    <input type="radio" name="category" value="" <?= $activeCategory === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                    전체
                </label>
            </div>
            <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
            <input type="hidden" name="page" value="1">
            <label class="admin-select">목록 수
                <select name="per_page" onchange="this.form.submit()">
                    <?php foreach ([10, 20, 30] as $count): ?>
                        <option value="<?= $count ?>" <?= $perPage === $count ? 'selected' : '' ?>><?= $count ?>개</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>

        <form id="sortForm" method="post" action="/admin/action.php">
            <input type="hidden" name="action" value="sort">
            <div class="admin-list" data-sortable-list>
                <?php if (!$pagedModels): ?>
                    <div class="admin-empty">조건에 맞는 게시물이 없습니다.</div>
                <?php endif; ?>
                <?php foreach ($pagedModels as $index => $model): ?>
                    <?php $status = model_status($model); ?>
                    <article class="admin-row" draggable="true" data-sort-id="<?= h($model['id']) ?>">
                        <span class="drag-handle"><?= (($page - 1) * $perPage) + $index + 1 ?></span>
                        <div>
                            <strong><?= h($model['name'] ?? '') ?></strong>
                            <span><?= h(surgery_tags($model)) ?></span>
                        </div>
                        <div class="admin-image-strip" aria-label="<?= h(($model['name'] ?? '') . ' 이미지 목록') ?>">
                            <?php foreach (array_slice($model['images'] ?? [], 0, 5) as $imageIndex => $image): ?>
                                <img src="<?= h(public_url($image['path'] ?? '')) ?>" alt="<?= h(($model['name'] ?? '') . ' 이미지 ' . ($imageIndex + 1)) ?>">
                            <?php endforeach; ?>
                        </div>
                        <time><?= h($model['contract_start'] ?? '') ?> ~ <?= h($model['contract_end'] ?? '') ?></time>
                        <span class="state is-<?= h($status) ?>"><?= h(status_label($status)) ?></span>
                        <div class="row-actions">
                            <a class="edit" href="/admin/edit.php?id=<?= h($model['id']) ?>">수정</a>
                            <button class="delete" type="submit" form="delete-<?= h($model['id']) ?>">삭제</button>
                            <a class="preview" href="/today.php?slug=<?= h($model['slug'] ?? '') ?>" target="_blank" rel="noopener">미리보기</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="order" id="sortOrder" value="">
            <?php if ($pagedModels): ?>
                <button class="save-order" type="submit">순서 저장</button>
            <?php endif; ?>
        </form>

        <nav class="admin-pagination" aria-label="페이지 이동">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a class="<?= $i === $page ? 'is-active' : '' ?>" href="/admin/today_models.php?tab=<?= h($activeTab) ?>&category=<?= h($activeCategory) ?>&per_page=<?= h($perPage) ?>&page=<?= $i ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>

        <?php foreach ($models as $model): ?>
            <form id="delete-<?= h($model['id']) ?>" method="post" action="/admin/action.php" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= h($model['id']) ?>">
            </form>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>


