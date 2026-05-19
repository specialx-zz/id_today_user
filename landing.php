<?php
require __DIR__ . '/admin/landing_builder/_lib.php';

$store = lb_load_store();
$slug = (string) ($_GET['slug'] ?? '');
$page = lb_find_page_by_slug($store['pages'] ?? [], $slug);
if (!$page || ($page['status'] ?? 'draft') === 'hidden') {
    http_response_code(404);
    echo 'Landing page not found.';
    exit;
}

$campaign = $page['campaign'] ?? [];
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= lb_h($page['title'] ?? '랜딩페이지') ?></title>
    <link rel="stylesheet" href="/assets/css/landing-builder.css?v=20260519a">
    <script src="/assets/js/landing-page.js?v=20260519a" defer></script>
</head>
<body class="lb-public">
<form class="lp-page" method="post" action="/admin/landing_builder/lead.php" data-landing-form>
    <input type="hidden" name="page_id" value="<?= lb_h($page['id'] ?? '') ?>">
    <input type="hidden" name="slug" value="<?= lb_h($page['slug'] ?? '') ?>">
    <input type="hidden" name="category" value="<?= lb_h($campaign['category'] ?? 'plusfriend') ?>">
    <input type="hidden" name="surgery" value="<?= lb_h($campaign['surgery'] ?? ($page['title'] ?? '')) ?>">
    <input type="hidden" name="utm_source" value="<?= lb_h($campaign['utm_source'] ?? '') ?>">
    <input type="hidden" name="utm_medium" value="<?= lb_h($campaign['utm_medium'] ?? '') ?>">
    <input type="hidden" name="utm_campaign" value="<?= lb_h($campaign['utm_campaign'] ?? '') ?>">
    <input type="hidden" name="utm_content" value="<?= lb_h($campaign['utm_content'] ?? '') ?>">

    <?php foreach (($page['sections'] ?? []) as $section): ?>
        <section class="lp-section" data-base-height="<?= (int) ($section['height'] ?? 900) ?>">
            <div class="lp-section-canvas" style="height: <?= (int) ($section['height'] ?? 900) ?>px; background-image: url('<?= lb_h(lb_public_url((string) ($section['background'] ?? ''))) ?>');">
            <?php foreach (($section['components'] ?? []) as $component): ?>
                <?php
                    $type = (string) ($component['type'] ?? 'text');
                    $props = $component['props'] ?? [];
                    $style = sprintf(
                        'left:%spx;top:%spx;width:%spx;height:%spx;',
                        (int) ($component['x'] ?? 0),
                        (int) ($component['y'] ?? 0),
                        (int) ($component['w'] ?? 100),
                        (int) ($component['h'] ?? 50),
                    );
                ?>
                <?php if ($type === 'text'): ?>
                    <div class="lp-comp lp-text" style="<?= lb_h($style) ?> font-size:<?= (int) ($props['fontSize'] ?? 32) ?>px;color:<?= lb_h($props['color'] ?? '#111') ?>;text-align:<?= lb_h($props['align'] ?? 'center') ?>;">
                        <?= nl2br(lb_h($props['text'] ?? '텍스트')) ?>
                    </div>
                <?php elseif ($type === 'choice'): ?>
                    <label class="lp-comp lp-choice" style="<?= lb_h($style) ?>">
                        <input type="checkbox" name="choices[]" value="<?= lb_h($props['value'] ?? ($props['title'] ?? '')) ?>">
                        <span class="lp-choice-box"></span>
                        <?php if (!empty($props['badge'])): ?><em><?= lb_h($props['badge']) ?></em><?php endif; ?>
                        <span>
                            <small><?= lb_h($props['eyebrow'] ?? '') ?></small>
                            <strong><?= lb_h($props['title'] ?? '상품명') ?></strong>
                        </span>
                        <b><?= lb_h($props['price'] ?? '') ?></b>
                    </label>
                <?php elseif ($type === 'name'): ?>
                    <label class="lp-comp lp-input" style="<?= lb_h($style) ?>">
                        <span><?= lb_h($props['label'] ?? '이름') ?></span>
                        <input type="text" name="name" maxlength="20" autocomplete="name">
                    </label>
                <?php elseif ($type === 'phone'): ?>
                    <label class="lp-comp lp-input" style="<?= lb_h($style) ?>">
                        <span><?= lb_h($props['label'] ?? '전화번호') ?></span>
                        <input type="tel" name="phone" maxlength="13" autocomplete="tel">
                    </label>
                <?php elseif ($type === 'privacy'): ?>
                    <label class="lp-comp lp-privacy" style="<?= lb_h($style) ?>">
                        <input type="checkbox" name="<?= lb_h($props['name'] ?? 'agree_privacy') ?>" value="Y" checked>
                        <span><?= lb_h($props['label'] ?? '개인정보 수집 및 이용에 동의[필수]') ?></span>
                    </label>
                <?php elseif ($type === 'submit'): ?>
                    <button class="lp-comp lp-submit" style="<?= lb_h($style) ?>" type="submit"><?= lb_h($props['text'] ?? '신청하기') ?></button>
                <?php elseif ($type === 'live'): ?>
                    <div class="lp-comp lp-live" style="<?= lb_h($style) ?>">
                        <ul>
                            <li>김** (010 - **** - 1970) 신청했습니다~!</li>
                            <li>전** (010 - **** - 2355) 신청했습니다~!</li>
                            <li>이** (010 - **** - 6221) 신청했습니다~!</li>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</form>
</body>
</html>
