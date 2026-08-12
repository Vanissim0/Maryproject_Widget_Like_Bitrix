<?php

use Bitrix\Main\Application;

$elementId = (int) ($arResult['ID'] ?? 123);
$likeCount = max(0, (int) ($arResult['PROPERTIES']['LIKES_COUNT']['VALUE'] ?? 0));
$likedElements = (array) Application::getInstance()->getSession()->get('vidjet_like_elements');
$isLiked = !empty($likedElements[(string) $elementId]);
?>

<div class="like-widget">
    <button
        type="button"
        class="like-btn js-like-btn<?= $isLiked ? ' is-liked' : '' ?>"
        data-element-id="<?= $elementId ?>"
        data-url="/local/ajax/like-handler.php"
        aria-pressed="<?= $isLiked ? 'true' : 'false' ?>"
    >
        <span class="like-btn__icon" aria-hidden="true">❤️</span>
        <span class="like-btn__text">Лайк</span>
        <span class="like-count js-like-count"><?= $likeCount ?></span>
    </button>
    <span class="like-error js-like-error" role="status" aria-live="polite"></span>
</div>

<script>
    window.likeWidgetConfig = <?= CUtil::PhpToJSObject([
        'sessid' => bitrix_sessid(),
    ]) ?>;
</script>
<script src="/local/templates/site/js/like.js" defer></script>

<style>
    .like-widget {
        display: inline-flex;
        align-items: center;
        font-family: Arial, sans-serif;
    }

    .like-btn {
        position: relative;
        display: inline-flex;
        align-items: center;
        min-height: 44px;
        padding: 6px 8px 6px 7px;
        border: 1px solid #ead7dc;
        border-radius: 999px;
        background: linear-gradient(180deg, #fff 0%, #fff8fa 100%);
        color: #272027;
        box-shadow: 0 8px 22px rgba(135, 39, 69, .08), inset 0 1px 0 rgba(255, 255, 255, .85);
        cursor: pointer;
        transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
        user-select: none;
    }

    .like-btn__icon {
        display: inline-block;
        margin-left: 2px;
        font-size: 16px;
        line-height: 1;
        transform: translateZ(0);
        transition: transform .18s ease;
    }

    .like-btn__text {
        margin-left: 9px;
        font-size: 14px;
        font-weight: 700;
        line-height: 1;
    }

    .like-count {
        min-width: 26px;
        margin-left: 10px;
        padding: 5px 9px;
        border-radius: 999px;
        background: #f3edf0;
        color: #5e5360;
        font-size: 13px;
        font-weight: 700;
        line-height: 1;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }

    .like-btn:hover {
        border-color: #ef9aac;
        box-shadow: 0 12px 28px rgba(135, 39, 69, .14), inset 0 1px 0 rgba(255, 255, 255, .9);
        transform: translateY(-1px);
    }

    .like-btn:hover .like-btn__icon {
        transform: scale(1.08);
    }

    .like-btn.is-liked {
        border-color: #e03a5f;
        background: linear-gradient(180deg, #fff7f9 0%, #ffe9ef 100%);
        color: #c91f49;
        box-shadow: 0 12px 30px rgba(224, 58, 95, .18);
    }

    .like-btn.is-liked .like-count {
        background: #e03a5f;
        color: #fff;
    }

    .like-btn:focus-visible {
        outline: 3px solid rgba(224, 58, 95, .24);
        outline-offset: 3px;
    }

    .like-btn:disabled {
        cursor: wait;
        opacity: .65;
        transform: none;
    }

    .like-error {
        margin-left: 12px;
        color: #b42318;
        font-size: 13px;
    }
</style>
