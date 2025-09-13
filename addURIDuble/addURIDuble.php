<?php

require '../vendor/autoload.php';

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Client\LongLivedAccessToken;
use AmoCRM\Collections\CustomFieldsValuesCollection;
use AmoCRM\Models\LeadModel;
use AmoCRM\Models\CustomFieldsValues\UrlCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\UrlCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueModels\UrlCustomFieldValueModel;


// ------------- CONFIG -------------
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6IjM0ZjkyMGZmOTBlNjFlZjc5MTBlZjAwNTA5ZGUyZTFhYjBmMGM4MTVkYWE2MTBkMjZmOTM2YjYzOGM3Zjk4MWE4ZjQzNzM4Y2EyOTc5YjU5In0.eyJhdWQiOiIyYTIzNmE1YS05Zjc5LTRiN2ItYWY5Zi0wYjNkMDZmZjQxNGIiLCJqdGkiOiIzNGY5MjBmZjkwZTYxZWY3OTEwZWYwMDUwOWRlMmUxYWIwZjBjODE1ZGFhNjEwZDI2ZjkzNmI2MzhjN2Y5ODFhOGY0MzczOGNhMjk3OWI1OSIsImlhdCI6MTc1NjY5OTczNiwibmJmIjoxNzU2Njk5NzM2LCJleHAiOjE5MTQzNjQ4MDAsInN1YiI6Ijk5Nzg1MjIiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJ1c2VyX2ZsYWdzIjowLCJoYXNoX3V1aWQiOiJkZDc5OTFhYy05Y2VkLTQxYjItYWI2ZS01ZGFkOTE2OWFkMjIiLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.sGQoE2wW-2_jLlbRaXGRTEn1g9zwRTbPFiycv0GUE85J4_-fNbH_rwDvmwj0XQaRlQa_KWr9gBNBSViAg1b0flgtfobjuA4bd5qyViDg4Yy9XyREp26LY0ulLGWB1nvMunDUibrUerHBQ0hNhGsaxNvbD61M0YTlwXq_v8RDk7m_VeWnCDAYBpE036cIGNoqgfOZ_zrQ_k_1uFjlDLbZvpFvRxHw3Kd3SIj6Z6rtuJvCxT_LsckYtwENBPydpdpyVRR5jQ20DJjMIX_kTfEskAHZNv5V2bIOhUMVJXVuvR48y_pz1vCO3uE29WK0hwRTvBn1Q1uXpzbPdr_CvZmZyg';
$subdomain = 'dikarev.amocrm.ru';
$ORIGINAL_PIPELINE_ID = 2142262;
$TARGET_PIPELINE_ID = 609712; // ID воронки в которой дубликат
$TARGET_STAGE_ID = 79222437; // ID этапа в котором дубликат
$LINK_FIELD_ID = 372948; // ID поля "Ссылка на сделку"
$logFile = __DIR__ . '/log.txt';
// ----------------------------------



try {
    // Инициализация API клиента
    $apiClient = new AmoCRMApiClient();
    $longLivedAccessToken = new LongLivedAccessToken($accessToken);

    $apiClient->setAccessToken($longLivedAccessToken)
        ->setAccountBaseDomain($subdomain);
    logMessage("Webhook initialized successfully");
} catch (\Exception $e) {
    logMessage("API initialization error", $e->getMessage());
    exit;
}
// Получение данных вебхука
$input = file_get_contents('php://input');
$parsedJson = json_decode($input, true);

// Если JSON корректный — используем его
if (is_array($parsedJson) && !empty($parsedJson)) {
    $data = $parsedJson;
} elseif (!empty($_POST)) {
    // Если PHP уже распарсил form-data / x-www-form-urlencoded — возьмём $_POST
    $data = $_POST;
} elseif ($input !== '') {
    // Попробуем распарсить urlencoded вручную (на случай, если $_POST пуст)
    parse_str($input, $parsedParsed);
    $data = $parsedParsed;
} else {
    $data = [];
}

// Проверяем, что данные получены и это сделка
if (empty($data) || (!isset($data['leads']['add'][0]['id'])
        && !isset($data['leads']['update'][0]['id'])
        && !isset($data['leads']['status'][0]['id']))) {
    logMessage("Invalid webhook data format");
    exit;
}

// Получаем информацию о сделке
if (isset($data['leads']['add'][0]['id'])) {
    $leadData = $data['leads']['add'][0];
} elseif (isset($data['leads']['status'][0]['id'])) {
    $leadData = $data['leads']['status'][0];
} else {
    $leadData = $data['leads']['update'][0];
}
$leadId = $leadData['id'];


// Получаем полную информацию о сделке
try {
    $originalLead = $apiClient->leads()->getOne($leadId);
} catch (\Exception $e) {
    logMessage("Error retrieving lead", $e->getMessage());
    exit;
}

try {
    // Поиск сделки по названию во второй воронке
    $leadName ="Автосделка: " . $originalLead->getName();
    // Поиск дубликата во второй воронке
    $duplicateLead = findDuplicateByNameAndStage($leadName, $TARGET_PIPELINE_ID, $TARGET_STAGE_ID);
}
catch (\Exception $e) {
    logMessage("Error retrieving lead", $e->getMessage());
    exit;
}

try {
    // Формируем URL оригинальной сделки
    $originalUrl = "https://{$subdomain}/leads/detail/{$leadId}";

    // Создаем коллекцию кастомных полей
    $cfCollection = new CustomFieldsValuesCollection();

    // Создаем поле для ссылки
    $textField = (new UrlCustomFieldValuesModel())->setFieldId($LINK_FIELD_ID);
    $textField->setValues(
        (new UrlCustomFieldValueCollection())
            ->add((new UrlCustomFieldValueModel())->setValue($originalUrl))
    );
    $cfCollection->add($textField);

    // Создаем модель сделки для обновления
    $leadToUpdate = new LeadModel();
    $leadToUpdate->setId($duplicateLead["id"]);
    $leadToUpdate->setCustomFieldsValues($cfCollection);

    // Обновляем сделку
    $result = $apiClient->leads()->updateOne($leadToUpdate);

    logMessage("Successfully added link to duplicate", [
        'duplicate_id' => $duplicateLead["id"],
        'original_id' => $leadId,
        'url' => $originalUrl
    ]);

    return true;

} catch (\Throwable $e) {
    logMessage("Error adding link to duplicate: " . $e->getMessage());
    return false;
}

function logMessage($message, $data = null)
{
    global $logFile;
    $timestamp = "[" . date('Y-m-d H:i:s') . "] ";

    $logContent = $timestamp . $message . "\n";

    if ($data !== null) {
        if (is_array($data) || is_object($data)) {
            $logContent .= json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        } else {
            $logContent .= $data . "\n";
        }
    }

    $logContent .= "--------------------------------------------------\n";

    file_put_contents($logFile, $logContent, FILE_APPEND);
}

function findDuplicateByNameAndStage($leadName, $pipelineId, $stageId) {
    global $subdomain, $accessToken;

    // Формируем URL для поиска
    $searchUrl = "https://{$subdomain}/api/v4/leads?" .
        http_build_query([
            'query' => $leadName,
            'filter[pipeline_id]' => $pipelineId,
            'filter[status_id]' => $stageId,
            'order[created_at]' => 'desc',
            'limit' => 50
        ]);

    try {
        // Выполняем запрос к API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $searchUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$accessToken}",
            "Content-Type: application/json",
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            logMessage("API request failed with code: $httpCode");
            return null;
        }

        $data = json_decode($response, true);

        if (!isset($data['_embedded']['leads'])) {
            logMessage("No leads found in response");
            return null;
        }

        $leads = $data['_embedded']['leads'];
        logMessage("Found " . count($leads) . " potential duplicates");

        // Ищем точное совпадение по имени
        foreach ($leads as $lead) {
            if (isset($lead['name']) && $lead['name'] === $leadName) {
                logMessage("Exact match found: " . $lead['id']);
                return $lead;
            }
        }

        // Если точного совпадения нет, ищем похожие названия
        foreach ($leads as $lead) {
            if (isset($lead['name']) && similar_text($lead['name'], $leadName) > 80) {
                logMessage("Similar match found: " . $lead['id']);
                return $lead;
            }
        }

        logMessage("No matching duplicates found");
        return null;

    } catch (\Throwable $e) {
        logMessage("Search error: " . $e->getMessage());
        return null;
    }
}