<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';

use AmoCRM\Client\LongLivedAccessToken;
    
$apiClient = new \AmoCRM\Client\AmoCRMApiClient();

$longLivedAccessToken = new LongLivedAccessToken('eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6IjczNDdmZjYyY2E5ZGRmMDEwYjhlMTQ5MGU5MzczYmFjNmVjY2M2ODZlN2E4NGVhODgyYmMwM2QwNjdhYWJiNDk3MzUzNDVhNDY1N2IzZTcyIn0.eyJhdWQiOiI5OWRmODgzMi02MTZjLTQyMGYtYmNlNy1iYWEyZTYwMWQxZGQiLCJqdGkiOiI3MzQ3ZmY2MmNhOWRkZjAxMGI4ZTE0OTBlOTM3M2JhYzZlY2NjNjg2ZTdhODRlYTg4MmJjMDNkMDY3YWFiYjQ5NzM1MzQ1YTQ2NTdiM2U3MiIsImlhdCI6MTc1MTAzMDU3OSwibmJmIjoxNzUxMDMwNTc5LCJleHAiOjE4MzAyMTEyMDAsInN1YiI6IjMwNTg1NDMiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbImNybSIsImZpbGVzIiwiZmlsZXNfZGVsZXRlIiwibm90aWZpY2F0aW9ucyIsInB1c2hfbm90aWZpY2F0aW9ucyJdLCJoYXNoX3V1aWQiOiJlYjVmZDBmMy0zOWJiLTRkNGQtOWYzZi1iMDgwOWJjY2RmNTciLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.e4Qx5uFTVFAwGXOSmrsxAtZlm78_Z8COuQZChR_1LLnaanSmnKNXc5SgpJ3W9mZY_yQW79TZmvR1L1Tc0DYXbi41Yys4M--eGL_dWUzk7w0ecz8s3DjCHFBCVy1jXxUqYM-g4EzYvAP5s3R3lDi9UIf3FDXtyyoCpEVHm8JSqGO17Plx0ALE_lRS5l8ke4Sg4b6E176YkY22RgRT4HGLHI1v5EBj_tdPXiuGBu3GlOfUGs_9iettJNNArIkO4RNu8UenKvBnk4BeQhFwzfVhdQpidRDhbnfoG6eg7X_gP9rStcdTCUv5p7me3xftJ_4TG7X_skqm0qq6znafRb9kvw');

$apiClient->setAccessToken($longLivedAccessToken)
    ->setAccountBaseDomain('dikarev.amocrm.ru');

$leads = $_REQUEST['leads']['status'] ?? $_REQUEST['leads']['add'] ?? [['id' => $_GET['id']]];

foreach ($leads as $lead) {
    $leadId = $lead['id'];
    
    // Получаем список сделок без параметров (или с null)
    $leadItem = $apiClient->leads()->getOne($leadId);

    $customFields = $leadItem->getCustomFieldsValues();
    
    // Получаем значение поля _YM_UID
    $ymUid = null;
    foreach ($customFields as $field) {
        if ($field->getFieldCode() === '_YM_UID') {
            $values = $field->getValues();
            if (!empty($values)) {
                $ymUid = $values[0]->getValue();
                break;
            }
        }
    }
    
    // set moscow time
    date_default_timezone_set('Europe/Moscow');
    
    $oauthToken = 'y0__xCNlvGfARid0Dggyrfj1BMwjIKEhAiiBcKGsZk07s-ZgtoXfZlb78-t0g'; // OAuth-токен
    $counterId = 94379493; // идентификатор счетчика
    $client_id_type = 'CLIENT_ID'; // или USER_ID / YCLID
    
    $metrikaOffline = new \Meiji\YandexMetrikaOffline\Conversion($oauthToken);
    $metrikaConversionUpload = $metrikaOffline->upload($counterId, $client_id_type);
    $metrikaConversionUpload->comment('Комментарий к загрузке'); // Опционально
    
    $goalId = $_REQUEST['goal_id'] ?? '';
    
    $metrikaConversionUpload->addConversion($ymUid, $goalId, time()); // Добавяем конверсию
    
    $uploadResult = $metrikaConversionUpload->send(); // Отправляем данные. $uploadResult содержит информацию о передаче, в соотвествии с объектом "uploading"
    
    echo '<pre>';
    print_r($ymUid);
    echo '<br>';
    print_r($goalId);
    echo '<br>';
    print_r(time());
    print_r($uploadResult);
    echo '</pre>';
    
    
    file_put_contents('log.txt', print_r([$ymUid, $goalId, time()], true) . "\n", FILE_APPEND);
    file_put_contents('log.txt', print_r($uploadResult, true) . "\n", FILE_APPEND);
}
