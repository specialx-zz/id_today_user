<?php
require __DIR__ . '/../includes.php';
$store = load_store();
$categories = $store['categories'] ?? [];
$id = (int) ($_GET['id'] ?? 0);
$model = $id ? find_model($store['models'] ?? [], $id) : null;
$isEdit = (bool) $model;
$selected = $model ? selected_surgery_names($model) : [];
$selectedSurgeries = $model['surgeries'] ?? [];
$images = $model['images'] ?? [];
$galleryEffect = gallery_effect_value($model ?? []);
$galleryEffects = gallery_effect_options();
?>
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? '오늘의 성형 수정' : '오늘의 성형 등록' ?></title>
    <link rel="stylesheet" href="/assets/css/today-surgery.css?v=20260519g">
    <script src="/assets/js/today-surgery.js?v=20260519g" defer></script>
</head>
<body class="admin-shell">
<aside class="admin-nav">
    <strong>아이디병원</strong>
    <a href="/admin/today_models.php" class="is-active">오늘의성형</a>
</aside>

<main class="admin-main">
    <header class="admin-top">
        <div>
            <p>Today Surgery</p>
            <h1><?= $isEdit ? '수정 페이지' : '추가 등록 페이지' ?></h1>
        </div>
        <a class="secondary-button" href="/admin/today_models.php">목록으로</a>
    </header>

    <form class="admin-form" method="post" action="/admin/save.php" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= h($model['id'] ?? '') ?>">
        <input type="hidden" name="current_profile" value="<?= h($model['profile_image'] ?? '') ?>">
        <div class="form-grid">
            <label class="span-2">이름
                <input type="text" name="name" value="<?= h($model['name'] ?? '') ?>" required>
            </label>
            <fieldset class="form-control form-control--dates">
                <legend>모델 계약 기간</legend>
                <div class="date-range">
                    <label>시작
                        <input type="date" name="contract_start" value="<?= h($model['contract_start'] ?? date('Y-m-d')) ?>" required data-contract-start>
                    </label>
                    <span aria-hidden="true">~</span>
                    <label>종료
                        <input type="date" name="contract_end" value="<?= h($model['contract_end'] ?? date('Y-m-d', strtotime('+1 year'))) ?>" required data-contract-end>
                    </label>
                </div>
            </fieldset>
            <fieldset class="form-control form-control--compact">
                <legend>상태</legend>
                <label class="ios-status-toggle">
                    <input type="checkbox" name="status" value="open" <?= ($model['status'] ?? 'open') === 'open' ? 'checked' : '' ?>>
                    <span class="ios-status-toggle__track" aria-hidden="true"></span>
                    <span class="ios-status-toggle__text">
                        <span class="ios-status-toggle__open">오픈</span>
                        <span class="ios-status-toggle__hidden">숨김</span>
                    </span>
                </label>
            </fieldset>
            <fieldset class="form-control form-control--wide">
                <legend>이미지 전환 효과</legend>
                <div class="effect-picker" role="radiogroup" aria-label="이미지 전환 효과">
                    <?php foreach ($galleryEffects as $value => $label): ?>
                        <label>
                            <input type="radio" name="gallery_effect" value="<?= h($value) ?>" <?= $galleryEffect === $value ? 'checked' : '' ?>>
                            <span><?= h($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <input type="hidden" name="slug" value="<?= h($model['slug'] ?? '') ?>">

            <div class="span-all">
                <div class="surgery-picker">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <?php
                            $selectedName = $selected[$i] ?? '';
                            $selectedCategory = $selectedSurgeries[$i]['category'] ?? '';
                            $isKnownName = false;
                            foreach ($categories as $items) {
                                if (in_array($selectedName, $items, true)) {
                                    $isKnownName = true;
                                    break;
                                }
                            }
                        ?>
                        <label>수술명 <?= $i + 1 ?>
                            <select name="surgery_category_<?= $i ?>" data-surgery-category aria-label="수술명 <?= $i + 1 ?> 상위 분류">
                                <option value="">분류선택</option>
                                <?php foreach (array_keys($categories) as $group): ?>
                                    <option value="<?= h($group) ?>" <?= $selectedCategory === $group ? 'selected' : '' ?>><?= h($group) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="surgery_<?= $i ?>" data-surgery-name>
                                <option value="">선택없음</option>
                                <?php foreach ($categories as $group => $items): ?>
                                    <optgroup label="<?= h($group) ?>" data-category="<?= h($group) ?>">
                                        <?php foreach ($items as $item): ?>
                                            <?php $value = $group . '|' . $item; ?>
                                            <option value="<?= h($value) ?>" data-category="<?= h($group) ?>" <?= ($selected[$i] ?? '') === $item ? 'selected' : '' ?>><?= h($item) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="surgery_custom_<?= $i ?>" value="<?= h($selectedName) ?>" placeholder="직접 입력">
                        </label>
                    <?php endfor; ?>
                </div>
                <p class="form-note">드롭다운에서 고르면 아래 입력칸에 자동으로 들어갑니다. 실제 저장되는 문구는 직접 입력칸 기준이며 프론트에는 해시태그로 노출됩니다.</p>
            </div>

            <label class="image-field">
                <span>썸네일 이미지 1:1</span>
                <?php if (!empty($model['profile_image'])): ?><img src="<?= h(public_url($model['profile_image'])) ?>" alt=""><?php endif; ?>
                <span class="edit-file-button">
                    <span>교체</span>
                    <input type="file" name="profile_image" accept="image/*" data-crop-aspect="1" data-crop-width="800" data-crop-height="800">
                </span>
            </label>

            <div class="span-all edit-image-section">
                <div class="edit-image-head">
                    <div>
                        <h2>상세 이미지 5장</h2>
                        <p>이미지를 드래그해서 순서를 바꿀 수 있습니다. 첫 번째 이미지가 프론트 기본 큰 이미지로 노출됩니다.</p>
                    </div>
                </div>
                <div class="edit-image-grid" data-edit-image-sort>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <?php $path = $images[$i]['path'] ?? ''; ?>
                        <div class="edit-image-card" draggable="true" data-edit-image-card>
                            <input type="hidden" name="image_path[]" value="<?= h($path) ?>">
                            <input type="hidden" name="image_file_key[]" value="image_file_<?= $i ?>">
                            <span class="edit-image-card__badge"><?= $i === 0 ? '메인' : '이미지 ' . ($i + 1) ?></span>
                            <button class="edit-image-card__handle" type="button" aria-label="이미지 순서 이동">
                                <span></span><span></span><span></span><span></span><span></span><span></span>
                            </button>
                            <?php if ($path): ?>
                                <img src="<?= h(public_url($path)) ?>" alt="">
                            <?php else: ?>
                                <div class="edit-image-empty">3:4</div>
                            <?php endif; ?>
                            <label class="edit-file-button">
                                <span>이미지 교체</span>
                                <input type="file" name="image_file_<?= $i ?>" accept="image/*" data-crop-aspect="0.75" data-crop-width="900" data-crop-height="1200">
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit">저장</button>
            <a href="/admin/today_models.php">취소</a>
        </div>
    </form>
</main>
<div class="crop-modal" data-crop-modal hidden>
    <div class="crop-dialog" role="dialog" aria-modal="true" aria-labelledby="cropTitle">
        <div class="crop-head">
            <div>
                <p>Image Crop Editor</p>
                <h2 id="cropTitle">이미지 비율 맞추기</h2>
            </div>
            <button type="button" data-crop-cancel aria-label="닫기">×</button>
        </div>
        <div class="crop-workspace">
            <div class="crop-stage" data-crop-stage>
                <img src="" alt="" data-crop-image>
                <div class="crop-mask"></div>
                <div class="crop-frame" data-crop-frame></div>
            </div>
            <aside class="crop-controls">
                <strong data-crop-ratio-label>권장 비율</strong>
                <p>사진을 드래그해서 원하는 영역을 프레임 안에 맞추고, 확대/축소로 크기를 조절하세요.</p>
                <label>확대/축소
                    <input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom>
                </label>
                <label class="crop-check">
                    <input type="checkbox" data-crop-free>
                    <span>자유 이동 허용</span>
                </label>
                <div class="crop-tool-buttons">
                    <button type="button" data-crop-rotate-left>왼쪽 회전</button>
                    <button type="button" data-crop-rotate-right>오른쪽 회전</button>
                    <button type="button" data-crop-reset>가운데</button>
                </div>
            </aside>
        </div>
        <div class="crop-actions">
            <button type="button" data-crop-cancel>취소</button>
            <button type="button" data-crop-apply>적용</button>
        </div>
    </div>
</div>
</body>
</html>


