<?php

ob_start();

// Установим уровень отчетности об ошибках (убрать предупреждения и deprecated)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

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
    // Ваш код для получения пользователей
    $client = new AmoCrmClient($subdomain, $accessToken);
    $userClass = new AmoCrmUsers($client->GetClient());
    $users = $userClass->getAllUsers();

    $result = [];
    foreach ($users as $user) {
        $result[] = [
            'id' => $user->getId(),
            'name' => $user->getName(),
        ];
    }

    // Очищаем буфер, чтобы убрать возможные выводы
    ob_end_clean();

    echo json_encode($result);
    exit;

} catch (Exception $e) {
    ob_end_clean();
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}