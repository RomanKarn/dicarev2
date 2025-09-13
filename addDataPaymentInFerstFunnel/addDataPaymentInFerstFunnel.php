<?php

require '../vendor/autoload.php';

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Client\LongLivedAccessToken;
use AmoCRM\Collections\CustomFieldsValuesCollection;
use AmoCRM\Models\LeadModel;

use AmoCRM\Models\CustomFieldsValues\NumericCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\DateCustomFieldValuesModel;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\NumericCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueCollections\DateCustomFieldValueCollection;
use AmoCRM\Models\CustomFieldsValues\ValueModels\NumericCustomFieldValueModel;
use AmoCRM\Models\CustomFieldsValues\ValueModels\DateCustomFieldValueModel;


// ------------- CONFIG -------------
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6IjBhMTZkYWE0ODljYjljNTY1YmQ2NTE2ZDgzN2NhMWJjNmJhNzRjYjcyNDA3YmE3OTY3YTgyOTc2ZGNlZmMxMGUxM2YxOGUwYzZjNjRhZjIxIn0.eyJhdWQiOiJiNzA3ODcwYy1iNjhiLTRhN2MtOTJiMC03N2U1OGEwYjBhY2IiLCJqdGkiOiIwYTE2ZGFhNDg5Y2I5YzU2NWJkNjUxNmQ4MzdjYTFiYzZiYTc0Y2I3MjQwN2JhNzk2N2E4Mjk3NmRjZWZjMTBlMTNmMThlMGM2YzY0YWYyMSIsImlhdCI6MTc1NjcwNTM1NywibmJmIjoxNzU2NzA1MzU3LCJleHAiOjE5MTQzNjQ4MDAsInN1YiI6Ijk5Nzg1MjIiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJ1c2VyX2ZsYWdzIjowLCJoYXNoX3V1aWQiOiJmNjZlZGViNi1kYzFlLTQ1YzAtODA0Ny0wZDQwNmFiYTU5NWEiLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.JiowA5rO-mpb8GbA8Fojm_m4Bg_ypYl0SEMULe3wgLR7ZxjzpmpzN50-1awrlY1820gH7llqN1LarNUoPfoVxljIZdwMpAe1M6rsOb4_CsHOxAeAQ6adQLGdDHin6Wp7hwzZbh68N5Uk_jnau03rUHI9SN5RL1I3mc9dnO7VmbCNx2qCya83LHCsoAFtVvdMXzDilR7Na1WknTatV7bglUQD5bK4OAKBkAzD_-LUqeweGAyQ7fPqtTwLZqd34rUIHI4KOua7IxWuzUWlkkUUEyVXi1C_zHmK0jWzc_xUGQwh9ANIhmEfyGjy8ixmbv-wMCcazvN4pib2HKhUalKVkQ';
$subdomain = 'dikarev.amocrm.ru';
$ORIGINAL_PIPELINE_ID = 609712; // ID 2 воронки из которой берем данные
$TARGET_PIPELINE_ID = 2142262; // ID 1 воронки в которую переносим данные
$ORIGINAL_LEAD_ID_FIELD_URI = 372948;  // Поле 2 воронки, где храниться uri на id оригинальной сделки

// Важно чтобы начиналось с DATE или AMOUNT, от этого зависит тип данных
// Важны одинаковые названия в двух массивах, поскольку это ключ для сравнения
$ORIGINAL_ARRAY_FIELD = [
    'DATE_CONSULTATE1_PAYMENT_FIELD_ID' => 372232,
    'AMOUNT_CONSULTATE1_PAYMENT_FIELD_ID' => 372236,
    'DATE_CONSULTATE2_PAYMENT_FIELD_ID' => 372546,
    'AMOUNT_CONSULTATE2_PAYMENT_FIELD_ID' => 372550,
    'DATE_CONSULTATE3_PAYMENT_FIELD_ID' => 372548,
    'AMOUNT_CONSULTATE3_PAYMENT_FIELD_ID' => 372554,

    'DATE_PRE_FINAL_PAYMENT_FIELD_ID' => 372258,
    'AMOUNT_PRE_FINAL_PAYMENT_FIELD_ID' => 372252,

    'DATE_OPERASHION_PAYMENT_FIELD_ID' => 372250,
    'AMOUNT_OPERASHION_PAYMENT_FIELD_ID' => 372256,

    'AMOUNT_FINAL_PAYMENT_FIELD_ID' => 373018,

];

$DUBLE_ARRAY_FIELD = [
    'DATE_CONSULTATE1_PAYMENT_FIELD_ID' => 372232,
    'AMOUNT_CONSULTATE1_PAYMENT_FIELD_ID' => 372236,
    'DATE_CONSULTATE2_PAYMENT_FIELD_ID' => 372546,
    'AMOUNT_CONSULTATE2_PAYMENT_FIELD_ID' => 372550,
    'DATE_CONSULTATE3_PAYMENT_FIELD_ID' => 372548,
    'AMOUNT_CONSULTATE3_PAYMENT_FIELD_ID' => 372554,

    'DATE_PRE_FINAL_PAYMENT_FIELD_ID' => 372250,
    'AMOUNT_PRE_FINAL_PAYMENT_FIELD_ID' => 372252,

    'DATE_OPERASHION_PAYMENT_FIELD_ID' => 372258,
    'AMOUNT_OPERASHION_PAYMENT_FIELD_ID' => 372256,

    'AMOUNT_FINAL_PAYMENT_FIELD_ID' => 373018,
];

$dataFields = [];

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
    $lead = $apiClient->leads()->getOne($leadId);
} catch (\Exception $e) {
    logMessage("Error retrieving lead", $e->getMessage());
    exit;
}
try {
    //Формируем массив с данными из 2 воронки
    $customFields = $lead->getCustomFieldsValues();
    if ($customFields) {
        foreach ($DUBLE_ARRAY_FIELD as $key => $field) {
            $paymentField = $customFields->getBy('fieldId', $field);
            if ($paymentField && $paymentField->getValues()->count() > 0) {
                $data = $paymentField->getValues()->first()->getValue();
                $dataFields[$key] = $data;
            }
        }
    }

    if (empty($dataFields)) {
        logMessage("Payment fields not filled, skipping", $dataFields);
        exit;
    }

// Ищем ID оригинальной сделки
    $originalLeadId = null;

// Проверяем кастомное поле с URI оригинала
    if ($customFields) {
        $originalIdField = $customFields->getBy('fieldId', $ORIGINAL_LEAD_ID_FIELD_URI);
        logMessage("Original lead feald", $originalIdField->getValues()->first()->getValue());
        if ($originalIdField && $originalIdField->getValues()->count() > 0) {
            $url = $originalIdField->getValues()->first()->getValue();
            logMessage("Original lead uri", $url);

            $path = parse_url($url, PHP_URL_PATH);

            // Разбиваем путь на части по слэшам
            $parts = explode('/', $path);

            // ID будет последним элементом массива
            $originalLeadId = end($parts);

            if (empty($originalLeadId)) {
                logMessage("Original lead ID not found in URI: $originalLeadId");
                exit;
            }
        }
    }
} catch (\Exception $e) {
    logMessage("Error retrieving lead", $e->getMessage());
    exit;
}

try {

    $cfCollection = new CustomFieldsValuesCollection();

    //Заполняем коллекцию новыми значениями
    foreach ($dataFields as $key => $field) {
        $parts = explode('_', $key, 2);
        $type = $parts[0]; // поимаем какой у нас тип
        $data = factoryTypeFieldCollection($type, $ORIGINAL_ARRAY_FIELD[$key], $field);
        $cfCollection->add($data);
    }

// Обновляем оригинальную сделку
    $leadToUpdate = new LeadModel();
    $leadToUpdate->setId($originalLeadId);
    $leadToUpdate->setCustomFieldsValues($cfCollection);

    $apiClient->leads()->updateOne($leadToUpdate);

    logMessage("Payment data successfully transferred", [
        'original_lead' => $originalLeadId
    ]);
} catch (\Exception $e) {
    logMessage("Error updating original lead", $e->getMessage());
    exit;
}

function factoryTypeFieldCollection($type, $fieldId, $value)
{
    switch ($type) {
        case "DATE":
            $dateField = (new DateCustomFieldValuesModel())->setFieldId($fieldId);
            $dateField->setValues(
                (new DateCustomFieldValueCollection())
                    ->add((new DateCustomFieldValueModel())->setValue($value))
            );
            return $dateField;
        case "AMOUNT":
            $amountField = (new NumericCustomFieldValuesModel())->setFieldId($fieldId);
            $amountField->setValues(
                (new NumericCustomFieldValueCollection())
                    ->add((new NumericCustomFieldValueModel())->setValue((float)$value))
            );
            return $amountField;
        default:
            logMessage("Unknown type ", $type);
            exit;
    }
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
