<?php
require __DIR__ . '/includes.php';
$store = load_store();
$slug = $_GET['slug'] ?? '';
$model = find_model_by_slug($store['models'] ?? [], $slug);
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $model ? h($model['name']) . ' | 오늘의 성형' : '오늘의 성형' ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css">
    <link rel="stylesheet" href="/assets/css/today-surgery.css?v=20260519g">
    <script src="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.js" async></script>
    <script src="/assets/js/today-surgery.js?v=20260519g" defer></script>
</head>
<body>
<?php if (!$model || !is_model_public($model)): ?>
    <main class="expired-page">
        <section>
            <p>ID Hospital</p>
            <h1>계약 기간이 만료된 게시물입니다.</h1>
            <a href="/">오늘의 성형 목록으로 이동</a>
        </section>
    </main>
<?php else: ?>
    <main class="today-page today-page--single">
        <section class="today-hero today-hero--compact">
            <h1>오늘의 성형</h1>
            <p>일상을 더 빛나게 하는 수술은?</p>
        </section>
        <section class="today-single">
            <?php render_gallery_card($model); ?>
        </section>
    </main>
<?php endif; ?>
</body>
</html>
