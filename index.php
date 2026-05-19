<?php
require __DIR__ . '/includes.php';

$store = load_store();
$models = visible_models($store['models'] ?? []);
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>오늘의 성형 | 아이디병원</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css">
    <link rel="stylesheet" href="/assets/css/today-surgery.css?v=20260519g">
    <script src="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.js" async></script>
    <script src="/assets/js/today-surgery.js?v=20260519g" defer></script>
</head>
<body>
<main class="today-page">
    <section class="today-hero">
        <h1>오늘의 성형</h1>
        <p>일상을 더 빛나게 하는 수술은?</p>
    </section>

    <?php if (!$models): ?>
        <section class="empty-state">
            <h2>현재 노출 중인 게시물이 없습니다.</h2>
            <p>관리자에서 오픈 상태와 모델 계약기간을 확인해주세요.</p>
        </section>
    <?php else: ?>
        <section class="today-feed" aria-label="오늘의 성형 게시물">
            <?php foreach ($models as $model): ?>
                <?php render_gallery_card($model); ?>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
