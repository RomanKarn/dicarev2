<?php
// Включим буферизацию вывода
ob_start();

// Отключим вывод ошибок на экран
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Ваши подключения и инициализация
require_once __DIR__ . '/../../vendor/autoload.php';
require_once  __DIR__ . '/../lib/AmoCrmClient.php';
require_once  __DIR__ . '/../lib/LeadsData.php';
require_once  __DIR__ . '/../lib/ReportsCalculator.php';
require_once  __DIR__ . '/../lib/AmoCrmUsers.php';
require_once  __DIR__ . '/../lib/ToolsLog.php';

try {
    $accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6ImYzZWZlZGZkZmJmN2ZkN2Q3NzNhYTNiMWYzZmFiOGZmZTE5ZDY0YTVjYjEyMmJjZmFlN2RmYjRjMmVmZjQ0MDE3ZDdiMjhkNWYwNTQzMDA0In0.eyJhdWQiOiIwMGNhM2U2NS1mNzZiLTRmOTAtYWEwYS0zOTZkYWZlZWMxMGEiLCJqdGkiOiJmM2VmZWRmZGZiZjdmZDdkNzczYWEzYjFmM2ZhYjhmZmUxOWQ2NGE1Y2IxMjJiY2ZhZTdkZmI0YzJlZmY0NDAxN2Q3YjI4ZDVmMDU0MzAwNCIsImlhdCI6MTc1NzQ5NzQ1MSwibmJmIjoxNzU3NDk3NDUxLCJleHAiOjE5MTUyMjg4MDAsInN1YiI6Ijk5Nzg1MjIiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJ1c2VyX2ZsYWdzIjowLCJoYXNoX3V1aWQiOiJkM2MxYjM5MS1kOWQxLTRjOWUtODVlZS1kNzgzMWVlMjcxNjciLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.Kvbom48SAyMCmjtV9bTpNt8lN1q2WinR-8N5G3oVK1uvvDt8KlcPVqX-fOHlER7rw7mP48DwfjZbjnzd5zhqrEWa5Rs-UM0PHu7vGW30ACzTBhKT7XaqAejEKF1QV2cUTMOi_Z3jsuMMclmYTDTJtbcpn-_35f0quKkwCYh7to-PsmD9sYBNukMk-WlFLmvBhIVIM3iSovrtZczQlTetG3vG7mGZbFZPNgF-0EqgkQp1xYOBBPfO-390PIzU6jPpVJX2qoOP4ef9KJo1im9YWuf-rooLn1LXvpsLyB99e7NxnqkTAFBHYVDrZKNlJxTscUmfd3Jt2gN3lAnocU_UpA';
    $subdomain = 'dikarev.amocrm.ru';
    $pipelineId = 2142262;

    // Получение данных из запроса
    $input = json_decode(file_get_contents('php://input'), true);


    $dateFrom = strtotime($input['date_from'] . ' 00:00:00 -4 hours');
    $dateTo = strtotime($input['date_to'] . ' 23:59:59 -4 hours');
    $allDepartment = $input['all_department'];
    $userIds = $input['user_ids'] ?? [];

    // Инициализация клиента
    $client = new AmoCrmClient($subdomain, $accessToken);
    $userClass = new AmoCrmUsers($client->GetClient());
    $reportClass = new ReportsCalculator($client->GetClient());

    // Если выбран "весь отдел", получаем всех пользователей
    if ($allDepartment) {
        $allUsers = $userClass->getAllUsers();
        $userIds = [];
        foreach ($allUsers as $user) {
            $userIds[] = $user->getId();
        }
    }

    $reportData = [];
    foreach ($userIds as $userId) {
        $report = $reportClass->getReport($pipelineId, $userId, $dateFrom, $dateTo);
        $reportData[$userId] = $report;
    }

    // Очищаем буфер и отправляем заголовки
    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($reportData);

} catch (Exception $e) {
    // Очищаем буфер в случае ошибки
    ob_end_clean();
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()]);
}
?>