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
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6ImM0NmQzZGU3NjdjNjU2OWFkZWMwMTcyNGRlOWE2NTk4Y2NmZjNlZmY1N2FlNjAyYTkwMmRkMmE5NjYyODJjZDdiN2RiNDc4MGJmYzVkYTE4In0.eyJhdWQiOiI5MTVkMWMyOC1jYjM4LTQ0YmEtYjliYi1lYzY2NmRhNWUxYzUiLCJqdGkiOiJjNDZkM2RlNzY3YzY1NjlhZGVjMDE3MjRkZTlhNjU5OGNjZmYzZWZmNTdhZTYwMmE5MDJkZDJhOTY2MjgyY2Q3YjdkYjQ3ODBiZmM1ZGExOCIsImlhdCI6MTc1Njk4NTY4MCwibmJmIjoxNzU2OTg1NjgwLCJleHAiOjE5MTQ3MTA0MDQsInN1YiI6Ijk5Nzg1MjIiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJ1c2VyX2ZsYWdzIjowLCJoYXNoX3V1aWQiOiI4ZjE5N2JjNS04ZWIxLTQ1NjYtYmUzZi1iYzUyNDdmMGFjZDgiLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.mMDfG1QjzwkmrFTnfJ-pJ2ahDPGc9MQcFTtSz3rhQO3uKCqXE_PKUGqForF1FQmvJNVt3aKxGNaqqsnZfQ-WqPaws5tGnFsjt-44y-nQ7iZrkhcofGqF3QGgLZEzbjKw0PRhMxZiseA0_-2gW-PpRYMvixEVQR8zLM2E_2wQypDQGm5QfpmxedQcNyA_M4K2bBY7P5-3XfUQrTdwi3bAR_WUYr_06uMhd660U_v3zUY7BNI8gZ0oMGy3L7tfFqkiTS5D9snxJm4p0so_jWpbJZcvi6Yk1P8Oa_z-3hC4Ikx2RI9_Eo3hCIrPflR1vob7DR-KR6zgw5dyuq0Q3gjVbQ';
$subdomain = 'dikarev.amocrm.ru';
$RESPONSIBLE_FIELD_ID = 372402; // ID кастомного поля типа "список" с ответственными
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
    // Получаем значение кастомного поля с ответственным
    $responsibleUserId = getResponsibleFromCustomField($lead, $RESPONSIBLE_FIELD_ID);
    if (!$responsibleUserId) {
        logMessage("No responsible user found in custom field");
        exit;
    }
}
catch (\Exception $e) {
    logMessage("Error retrieving lead", $e->getMessage());
    exit;
}

// Обновляем ответственного в сделке
try {
    $lead->setResponsibleUserId($responsibleUserId);
    $updatedLead = $apiClient->leads()->updateOne($lead);
    echo json_encode([
        'success' => true,
        'message' => 'Responsible user updated successfully',
        'responsible_user_id' => $responsibleUserId
    ]);

} catch (\Exception $e) {
    logMessage("Error updating responsible user", $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Error updating responsible: ' . $e->getMessage()
    ]);
}

//Извлекает ID ответственного из кастомного поля
function getResponsibleFromCustomField($lead, $fieldId) {
    global $apiClient;
    $customFields = $lead->getCustomFieldsValues();

    if (!$customFields) {
        return null;
    }

    foreach ($customFields as $field) {
        if ($field->getFieldId() == $fieldId) {
            $values = $field->getValues();
            if (!$values->isEmpty()) {
                $listValueName = $values->first()->getValue();
                try {
                    // Получаем всех пользователей аккаунта
                    $users = $apiClient->users()->get();

                    // Перебираем пользователей в поисках совпадения
                    foreach ($users as $user) {
                        $userName = trim($user->getName());

                        // Сравниваем имена (можно настроить логику сравнения)
                        if (similar_text(mb_strtolower($userName), mb_strtolower($listValueName)) > 80 ||
                            levenshtein(mb_strtolower($userName), mb_strtolower($listValueName)) < 5) {
                            return $user->getId();
                        }

                        // Дополнительная проверка: если имя содержит искомую строку
                        if (mb_stripos($userName, $listValueName) !== false) {
                            return $user->getId();
                        }
                    }
                } catch (\Exception $e) {
                    logMessage("Error retrieving users", $e->getMessage());
                    return null;
                }
            }
        }
    }

    return null;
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