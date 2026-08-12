<?php

declare(strict_types=1);

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Application;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;

const LIKE_IBLOCK_ID = 123; // нужный ID нашего инфоблока для лайков
const LIKE_PROPERTY_CODE = 'LIKES_COUNT';
const LIKE_SESSION_KEY = 'vidjet_like_elements';

header('Content-Type: application/json; charset=UTF-8');

function likeJsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function likeGetCurrentCount(int $elementId): int
{
    $property = CIBlockElement::GetProperty(
        LIKE_IBLOCK_ID,
        $elementId,
        [],
        ['CODE' => LIKE_PROPERTY_CODE]
    )->Fetch();

    if (!$property) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Свойство счетчика лайков не найдено.',
        ], 500);
    }

    return max(0, (int) $property['VALUE']);
}

try {
    if (!Loader::includeModule('iblock')) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Модуль iblock недоступен.',
        ], 500);
    }

    $request = Context::getCurrent()->getRequest();

    if (!$request->isPost()) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Метод запроса не поддерживается.',
        ], 405);
    }

    if (!check_bitrix_sessid()) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Некорректный CSRF-токен.',
        ], 403);
    }

    $rawElementId = $request->getPost('elementId');
    $rawAction = $request->getPost('action');

    if (!is_scalar($rawElementId) || !is_scalar($rawAction)) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Некорректные параметры запроса.',
        ], 400);
    }

    $elementId = filter_var($rawElementId, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $action = (string) $rawAction;

    if ($elementId === false) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Некорректный ID элемента.',
        ], 400);
    }

    if (!in_array($action, ['like', 'unlike'], true)) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Некорректное действие.',
        ], 400);
    }

    $element = CIBlockElement::GetList(
        [],
        [
            'ID' => $elementId,
            'IBLOCK_ID' => LIKE_IBLOCK_ID,
            'ACTIVE' => 'Y',
        ],
        false,
        false,
        ['ID']
    )->Fetch();

    if (!$element) {
        likeJsonResponse([
            'success' => false,
            'error' => 'Элемент не найден.',
        ], 404);
    }

    $session = Application::getInstance()->getSession();
    $likedElements = (array) $session->get(LIKE_SESSION_KEY);
    $sessionElementKey = (string) $elementId;
    $isLiked = !empty($likedElements[$sessionElementKey]);
    $currentCount = likeGetCurrentCount((int) $elementId);
    $newCount = $currentCount;
    $changed = false;

    if ($action === 'like' && !$isLiked) {
        $newCount = $currentCount + 1;
        $likedElements[$sessionElementKey] = true;
        $isLiked = true;
        $changed = true;
    } elseif ($action === 'unlike' && $isLiked) {
        $newCount = max(0, $currentCount - 1);
        unset($likedElements[$sessionElementKey]);
        $isLiked = false;
        $changed = true;
    }

    if ($changed) {
        CIBlockElement::SetPropertyValuesEx(
            (int) $elementId,
            LIKE_IBLOCK_ID,
            [LIKE_PROPERTY_CODE => $newCount]
        );

        $session->set(LIKE_SESSION_KEY, $likedElements);
    }

    likeJsonResponse([
        'success' => true,
        'changed' => $changed,
        'liked' => $isLiked,
        'count' => $newCount,
    ]);
} catch (Throwable $exception) {
    AddMessage2Log($exception->getMessage(), 'vidjet-like');

    likeJsonResponse([
        'success' => false,
        'error' => 'Внутренняя ошибка сервера.',
    ], 500);
}
