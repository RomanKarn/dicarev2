<?php

require '../vendor/autoload.php';

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Client\LongLivedAccessToken;
use AmoCRM\Models\TaskModel;
use AmoCRM\Models\LeadModel;

$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6Ijk0MTgyNjM0NWU3NmNhMDY4MzIwNWQ5NWUyOTA5ZjVkYzExNGVjMDY3MjJlNGM4ODcyYThjMGFiZDFjMzQ3MDAwMWM0ZDkyZDdkNTk4ZmI0In0.eyJhdWQiOiJlNTk4OGUwOC0xMTg1LTQwOTgtYThkOS1jYTU1YjRhNjk3YzQiLCJqdGkiOiI5NDE4MjYzNDVlNzZjYTA2ODMyMDVkOTVlMjkwOWY1ZGMxMTRlYzA2NzIyZTRjODg3MmE4YzBhYmQxYzM0NzAwMDFjNGQ5MmQ3ZDU5OGZiNCIsImlhdCI6MTc1Njk5Mjg0MywibmJmIjoxNzU2OTkyODQzLCJleHAiOjE5MTQ3MTA0MDAsInN1YiI6Ijk5Nzg1MjIiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJ1c2VyX2ZsYWdzIjowLCJoYXNoX3V1aWQiOiJlNDZhN2I1NS1jNDM3LTQ1ZTUtOWY2NC0wYzA4OTNlOGUxODYiLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.hLvVqcTzkoMy-6p-icNF9FOimSlTP8taNvFDDMbqTVywasKnV9DWw2HdcYV3ywuu3l4-D7BxhaGNKHe79EE50IdLP8xpTgPbD_0N2kvw4q-CH418h85EuM_lsAioE7my789VJK4SvYETrTxYXhQ5cd6EMyyR8DEjzZS9GlEduxJBW-8cXMnuYnxI0eZpE7Vbm6PDS2g6DVnN2gfudWHhFM6-ko6Bzy6fjm_I-oNbzHZEM8BW835bahGzQM9V3HCipBvFM0dUdRNMeT_XnxGquU52V7kj8_7Mrh9P7rWNV68zd3GNmhgOTX8AgbFTttkbXVx-MYFoSJ_LMD-TNKfCpA';
$subdomain = 'dikarev.amocrm.ru';
$logFile = __DIR__ . '/log.txt';


$TASK_TYPE_ID = 1; // 1 - Звонок, 2 - Встреча, 3 - Написать письмо, 4 - Консультация
$TASK_TEXT = "Проведена итоговая операция оплаты. Проверьте.";
$TASK_COMPLETE_TILL = "+24 hour"; // Когда выполнить задачу (через 24 час)

// Инициализация API клиента
$apiClient = new AmoCRMApiClient();
$longLivedAccessToken = new LongLivedAccessToken($accessToken);

try {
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
$responsibleUserId = $lead->getResponsibleUserId();

if (!$responsibleUserId) {
    logMessage("No responsible user found for lead");
    exit;
}

try {
    $task = new TaskModel();

    // Устанавливаем параметры задачи
    $task->setTaskTypeId($TASK_TYPE_ID)
        ->setText($TASK_TEXT)
        ->setCompleteTill(strtotime($TASK_COMPLETE_TILL))
        ->setResponsibleUserId($responsibleUserId)
        ->setEntityId($lead->getId())
        ->setEntityType('leads');

    $createdTask = $apiClient->tasks()->addOne($task);

    logMessage("Task created successfully", [
        'lead_id' => $leadId,
        'lead_name' => $lead->getName(),
        'responsible_user_id' => $responsibleUserId,
        'task_id' => $createdTask->getId(),
        'task_text' => $TASK_TEXT,
        'complete_till' => $TASK_COMPLETE_TILL
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Task created successfully',
        'task_id' => $createdTask->getId(),
        'responsible_user_id' => $responsibleUserId
    ]);

} catch (\Exception $e) {
    logMessage("Error creating task", $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Error creating task: ' . $e->getMessage()
    ]);
}

function logMessage($message, $data = null) {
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