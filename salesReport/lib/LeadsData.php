<?php

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Collections\Leads\LeadsCollection;
use AmoCRM\Exceptions\AmoCRMApiException;
use AmoCRM\Filters\LeadsFilter;

//require '../../vendor/autoload.php';
//require_once __DIR__ . '/ToolsLog.php';
class LeadsData
{
    private $apiClient;
    // Маппинг кастомных полей (замените на реальные ID полей из вашего amoCRM)
    private $customFieldsMapping = [
        'taken_to_work' => 364742, // Переход в Взято в работу
        'target' => 364744, // Переход в Целевое обращение
        'consultation_appointed' => 364746, // Переход в Консультация назначена


        'unrealized' => 373156, // Переход в Нереализовано


        'consultation_held_1' => 372232, // Проведена консультация
        'consultation_held_2' => 372546, // Проведена консультация
        'consultation_held_3' => 372548, // Проведена консультация
        'consultation_payment_1' => 372236, // Оплата консультации
        'consultation_payment_2' => 372550, // Оплата консультации
        'consultation_payment_3' => 372554, // Оплата консультации

        'operation_appointed' => 372250, // Переход в Назначена дата операции (для предоплаты)
        'prepayment_amount' => 372252, // Сумма предоплаты (для предоплаты)


        'successfully_implemented_1' => 372258, // Переход в Успешно реализовано (для оплаты)
        'successfully_implemented_2' => 373142, // Переход в Успешно реализовано (для оплаты)
        'successfully_implemented_3' => 373148, // Переход в Успешно реализовано (для оплаты)
        'operation_payment_1' => 372256, // Оплата операции (для оплаты)
        'operation_payment_2' => 373144, // Оплата операции (для оплаты)
        'operation_payment_3' => 373150, // Оплата операции (для оплаты)
    ];

    public function __construct(AmoCRMApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getLeadFilter($pipelineId, $userId = null): LeadsCollection
    {
        try {
            $allLeads = new LeadsCollection();
            $page = 1;

            do {
                $filter = new LeadsFilter();
                $ok = $filter->setPipelineIds([$pipelineId]);
                if (!$ok) {
                    break;
                }
                if ($userId) {
                    $ok = $filter->setResponsibleUserId([$userId]);
                    if (!$ok) {
                        break;
                    }
                }

                $filter->setLimit(250);
                $filter->setPage($page);

                $leadsCollection = $this->apiClient->leads()->get($filter);


                if ($leadsCollection == null) {
                    break;
                }
                if ($leadsCollection->count() === 0) {
                    break;
                }

                foreach ($leadsCollection as $lead) {
                    if ($lead == null) {
                        break;
                    }
                    $allLeads->add($lead);
                }

                $page++;
                usleep(200000);
            } while ($leadsCollection->count() >= 250);

            if ($allLeads->count() === 0) {
                ToolsLog::LogMessage("Class " . static::class . " No leads found for pipeline ID: $pipelineId, user ID: " . ($userId ?? 'null'));
            }

            return $allLeads;
        } catch (AmoCRMApiException $e) {

            if ($e->getCode() === 204) {
                ToolsLog::LogMessage("Class " . static::class . " No content returned for pipeline ID: $pipelineId, user ID: " . ($userId ?? 'null'));
                return $allLeads; // Возвращаем пустую коллекцию
            }

            throw new Exception("Class " . static::class . ' Error fetching leads: ' . $e->getMessage());
        }
    }

    public function getCustomFieldValue($lead, $fieldCode)
    {
        $fieldId = $this->customFieldsMapping[$fieldCode] ?? null;
        if (!$fieldId) {
            return null;
        }

        $customFields = $lead->getCustomFieldsValues();
        if ($customFields) {
            foreach ($customFields as $field) {
                if ($field->getFieldId() == $fieldId) {
                    return $field->getValues()->first()->getValue();
                }
            }
        }

        return null;
    }
}

?>