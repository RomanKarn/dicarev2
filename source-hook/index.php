<?php

// Включаем отображение ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

require '../vendor/autoload.php';

use AmoCRM\Client\LongLivedAccessToken;
    
$apiClient = new \AmoCRM\Client\AmoCRMApiClient();

$longLivedAccessToken = new LongLivedAccessToken('eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6IjczNDdmZjYyY2E5ZGRmMDEwYjhlMTQ5MGU5MzczYmFjNmVjY2M2ODZlN2E4NGVhODgyYmMwM2QwNjdhYWJiNDk3MzUzNDVhNDY1N2IzZTcyIn0.eyJhdWQiOiI5OWRmODgzMi02MTZjLTQyMGYtYmNlNy1iYWEyZTYwMWQxZGQiLCJqdGkiOiI3MzQ3ZmY2MmNhOWRkZjAxMGI4ZTE0OTBlOTM3M2JhYzZlY2NjNjg2ZTdhODRlYTg4MmJjMDNkMDY3YWFiYjQ5NzM1MzQ1YTQ2NTdiM2U3MiIsImlhdCI6MTc1MTAzMDU3OSwibmJmIjoxNzUxMDMwNTc5LCJleHAiOjE4MzAyMTEyMDAsInN1YiI6IjMwNTg1NDMiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJoYXNoX3V1aWQiOiJlYjVmZDBmMy0zOWJiLTRkNGQtOWYzZi1iMDgwOWJjY2RmNTciLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.e4Qx5uFTVFAwGXOSmrsxAtZlm78_Z8COuQZChR_1LLnaanSmnKNXc5SgpJ3W9mZY_yQW79TZmvR1L1Tc0DYXbi41Yys4M--eGL_dWUzk7w0ecz8s3DjCHFBCVy1jXxUqYM-g4EzYvAP5s3R3lDi9UIf3FDXtyyoCpEVHm8JSqGO17Plx0ALE_lRS5l8ke4Sg4b6E176YkY22RgRT4HGLHI1v5EBj_tdPXiuGBu3GlOfUGs_9iettJNNArIkO4RNu8UenKvBnk4BeQhFwzfVhdQpidRDhbnfoG6eg7X_gP9rStcdTCUv5p7me3xftJ_4TG7X_skqm0qq6znafRb9kvw');

$apiClient->setAccessToken($longLivedAccessToken)
    ->setAccountBaseDomain('dikarev.amocrm.ru');

$leads = $_REQUEST['leads']['status'] ?? $_REQUEST['leads']['add'] ?? [['id' => $_GET['id']]];

define('EMOJI_REGEX', '/[\x{1F300}-\x{1F6FF}\x{1F900}-\x{1F9FF}\x{1FA70}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{FE0F}\x{1F1E6}-\x{1F1FF}]/u');
define('RUS_REGEX', '/[а-яА-ЯёЁ]/u');

foreach ($leads as $lead) {
    $leadId = $lead['id'];

    $leadItem = $apiClient->leads()->getOne($leadId);

    $customFields = $leadItem->getCustomFieldsValues();
    $customFieldsValues = $customFields ? $customFields->toArray() : [];

    # get where fieldName === "Текст последнего сообщения"

    $lastMessage = null;
    foreach ($customFieldsValues as $field) {
        // Проверяем, что поле действительно массив и содержит нужные ключи
        if (
            isset($field['field_name']) && $field['field_name'] === "Текст последнего сообщения" &&
            isset($field['values'][0]['value'])
        ) {
            $lastMessage = $field['values'][0]['value'];
            break;
        }
    }

    if ($lastMessage === null) {
        continue;
    }

    $isComment = str_contains($lastMessage, 'Оставил(а) комментарий');

    $lastMessage = str_replace('Оставил(а) комментарий', '', $lastMessage);

    $lastMessage = trim($lastMessage);

    if ($isComment && $lastMessage === '') {
        logLead($leadId, '', 'пустой комментарий - переводим в проигрыш');
        $leadItem
            ->setStatusId(143)       // «Закрыто и провалено»
            ->setLossReasonId(21258677);

        $apiClient->leads()->updateOne($leadItem);
        continue;
    }

    if ($lastMessage === null || $lastMessage === '') {
        logLead($leadId, '', 'пустое сообщение – пропущено');
        continue;
    }

    // === Проверяем условия ===
    $containsEmoji  = preg_match(EMOJI_REGEX, $lastMessage) === 1;
    $hasRussian     = preg_match(RUS_REGEX,   $lastMessage) === 1;
    $length         = mb_strlen($lastMessage, 'UTF-8');

    $shouldLose = false;
    $reason     = '';

    if ($containsEmoji) {
        // 1. Есть смайлик
        if (!$hasRussian && $length >= 1 && $length <= 3) {
            $shouldLose = true;
            $reason     = 'emoji без русского, длина 1‑3';
        }
    } else {
        // 2. Нет смайлика – смотрим только на длину
        if ($length >= 1 && $length <= 3) {
            $shouldLose = true;
            $reason     = 'нет emoji, длина 1‑3';
        }
    }

    // === Действие по результату ===
    if ($shouldLose) {
        $leadItem
            ->setStatusId(143)       // «Закрыто и провалено»
            ->setLossReasonId(21258677);

        $apiClient->leads()->updateOne($leadItem);
        logLead($leadId, $lastMessage, "переведён в проигрыш ($reason)");
    } else {
        logLead($leadId, $lastMessage, 'OK');
    }
}


echo 'ok';

function logLead($leadId, $lastMessage, $reason) {
    file_put_contents('log.txt', print_r([$leadId, $lastMessage, $reason], true) . "\n", FILE_APPEND);
}