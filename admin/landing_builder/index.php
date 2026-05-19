<?php
require __DIR__ . '/_lib.php';

$store = lb_load_store();
$pages = $store['pages'] ?? [];
usort($pages, fn (array $a, array $b) => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>랜딩 빌더</title>
    <link rel="stylesheet" href="/assets/css/landing-builder.css?v=20260519a">
</head>
<body class="lb-admin">
<aside class="lb-sidebar">
    <strong>아이디 랜딩</strong>
    <a href="/admin/today_models.php">오늘의성형</a>
    <a href="/admin/landing_builder/" class="is-active">랜딩 빌더</a>
</aside>

<main class="lb-main">
    <header class="lb-topbar">
        <div>
            <p>Landing Builder</p>
            <h1>랜딩페이지 관리</h1>
        </div>
        <a class="lb-primary" href="/admin/landing_builder/edit.php">새 랜딩 만들기</a>
    </header>

    <section class="lb-panel">
        <div class="lb-panel-head">
            <div>
                <h2>제작 목록</h2>
                <p>배경 이미지 위에 체크박스, 입력폼, 버튼을 올려서 랜딩을 구성합니다.</p>
            </div>
        </div>

        <div class="lb-list">
            <?php if (!$pages): ?>
                <div class="lb-empty">
                    아직 생성된 랜딩이 없습니다. 샘플 템플릿으로 첫 페이지를 만들어보세요.
                </div>
            <?php endif; ?>

            <?php foreach ($pages as $page): ?>
                <?php
                    $sectionCount = count($page['sections'] ?? []);
                    $componentCount = 0;
                    foreach (($page['sections'] ?? []) as $section) {
                        $componentCount += count($section['components'] ?? []);
                    }
                    $slug = (string) ($page['slug'] ?? '');
                ?>
                <article class="lb-row">
                    <div>
                        <strong><?= lb_h($page['title'] ?? '') ?></strong>
                        <span>/landing.php?slug=<?= lb_h($slug) ?></span>
                    </div>
                    <div class="lb-row-meta">
                        <span><?= lb_h($page['status'] ?? 'draft') ?></span>
                        <span><?= $sectionCount ?> sections</span>
                        <span><?= $componentCount ?> components</span>
                    </div>
                    <time><?= lb_h($page['updated_at'] ?? '-') ?></time>
                    <div class="lb-row-actions">
                        <a href="/admin/landing_builder/edit.php?id=<?= lb_h($page['id'] ?? '') ?>">수정</a>
                        <a href="/landing.php?slug=<?= lb_h($slug) ?>" target="_blank" rel="noopener">보기</a>
                        <form method="post" action="/admin/landing_builder/save.php" onsubmit="return confirm('삭제하시겠습니까?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= lb_h($page['id'] ?? '') ?>">
                            <button type="submit">삭제</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
</body>
</html>
