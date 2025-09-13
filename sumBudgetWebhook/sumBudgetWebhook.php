    <?php

    require '../vendor/autoload.php';

    use AmoCRM\Client\AmoCRMApiClient;
    use AmoCRM\Client\LongLivedAccessToken;
    use AmoCRM\Collections\CustomFieldsValuesCollection;
    use AmoCRM\Models\CustomFieldsValues\NumericCustomFieldValuesModel;
    use AmoCRM\Models\CustomFieldsValues\ValueCollections\NumericCustomFieldValueCollection;
    use AmoCRM\Models\CustomFieldsValues\ValueModels\NumericCustomFieldValueModel;

    $accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIsImp0aSI6IjAxMzljN2Y3NjE3MTk1MTBmNDc2ZjNiN2ZlNWFkM2RjMTk1MTFiODE3MWJiMTExNWM0OTY3Yjc3ODljMmY1MDZkNGIzYzk1YWFjNDc0NjI2In0.eyJhdWQiOiIyMTg3NDkyZi0zZDQ1LTQzYzMtODA2Yy1iOWYxOGNjMDdiMzEiLCJqdGkiOiIwMTM5YzdmNzYxNzE5NTEwZjQ3NmYzYjdmZTVhZDNkYzE5NTExYjgxNzFiYjExMTVjNDk2N2I3Nzg5YzJmNTA2ZDRiM2M5NWFhYzQ3NDYyNiIsImlhdCI6MTc1NjI3NjcxNCwibmJmIjoxNzU2Mjc2NzE0LCJleHAiOjE3NjQ0NjA4MDAsInN1YiI6IjMwNTg1NDMiLCJncmFudF90eXBlIjoiIiwiYWNjb3VudF9pZCI6MTQ5NTk1MzEsImJhc2VfZG9tYWluIjoiYW1vY3JtLnJ1IiwidmVyc2lvbiI6Miwic2NvcGVzIjpbInB1c2hfbm90aWZpY2F0aW9ucyIsImZpbGVzIiwiY3JtIiwibm90aWZpY2F0aW9ucyJdLCJ1c2VyX2ZsYWdzIjowLCJoYXNoX3V1aWQiOiJhMjIyNzg3Ny0wYjI4LTQ0ZmEtOGY4Yi1lMGU5YTAwYTVkZGQiLCJhcGlfZG9tYWluIjoiYXBpLWEuYW1vY3JtLnJ1In0.YRXbtWJm30a_iwJMNd1fl2jHYsx3bZ3cBAHKKl-25NInUHrdo5BOi1JbhM824lz7C5rNk-IFtQoplr20o068CWpcR_Zd8cZtPScd_mAz8dP3hTyh1NHnr24sho26m3e2khosYmernPkT3nIMa2bPP6KXABRBj4x7jnOGfDb2k8kTUxZdxPIxl6FXBjXboUAFYnI3G_6ZpZQ7iUiWkf3KCRiyOOu2WtsbNO0L2kTLhEX-r_8Tt7iU-epTAiH5rAlnCkVt4_yP0SOqif_MUauWfWe9_HDro8tomPdDOYNThaa1dzcXH0CrnAWdo5TkBaKGKQjibjr9JdiyxOjAr2ULqA';
    $subdomain = 'dikarev.amocrm.ru';
    $logFile = __DIR__ . '/budget_webhook_log.txt';

    // ID полей, которые нужно суммировать
    $fieldsToSum = [
        'cost_consultation_1' => 372236,
        'cost_consultation_2' => 372550,
        'cost_consultation_3' => 372554,
        'pre_pay' => 372252,
        'operashion_pay' => 372256,
    ];

    // ID поля "Бюджет"
    $budgetFieldId = 373018;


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

    // Получаем кастомные поля сделки
    $customFields = $lead->getCustomFieldsValues();
    $sum = 0;

    if ($customFields) {
        foreach ($customFields as $field) {
            $fieldId = $field->getFieldId();
            $fieldValue = $field->getValues()->first()->getValue();

            // Проверяем, нужно ли суммировать это поле
            if (in_array($fieldId, $fieldsToSum)) {
                $numericValue = (float) $fieldValue;
                $sum += $numericValue;
            }
        }
    }

    // Обновляем поле "Бюджет"
    try {
        $customFieldsCollection = new CustomFieldsValuesCollection();

        // Создаем или обновляем поле "Бюджет"
        $budgetField = new NumericCustomFieldValuesModel();
        $budgetField->setFieldId($budgetFieldId);

        $budgetValue = (new NumericCustomFieldValueCollection())
            ->add((new NumericCustomFieldValueModel())
                ->setValue($sum));

        $budgetField->setValues($budgetValue);
        $customFieldsCollection->add($budgetField);

        // Обновляем сделку
        $lead->setCustomFieldsValues($customFieldsCollection);
        $updatedLead = $apiClient->leads()->updateOne($lead);

        logMessage("Budget field updated successfully", [
            'lead_id' => $leadId,
            'budget_value' => $sum
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Budget updated successfully',
            'budget' => $sum
        ]);

    } catch (\Exception $e) {
        logMessage("Error updating budget field", $e->getMessage());

        echo json_encode([
            'success' => false,
            'message' => 'Error updating budget: ' . $e->getMessage()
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