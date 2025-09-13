<?php
use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Exceptions\AmoCRMApiException;

//require '../../vendor/autoload.php';
//require_once __DIR__ . '/ToolsLog.php';
class ReportsCalculator
{
    private $apiClient;

    public function __construct(AmoCRMApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getReport($pipelineId, $leadsId, int $dateFrom, int $dateTo)
    {
        try {
            $leads = new LeadsData($this->apiClient);
            $report = [
                'Заявок в работе' => ['count' => 0, 'details' => []],
                'Закрыто нереализ' => ['count' => 0, 'details' => []],
                'Целевые' => ['count' => 0, 'details' => []],
                'Консульт. назначена из целевых' => ['count' => 0, 'details' => []],
                'Консульт проведено из целевых' => ['count' => 0, 'details' => []],
                'Консульт проведено всего' => ['count' => 0, 'details' => []],
                'Операций назначено из целевых' => ['count' => 0, 'details' => []],
                'Операция назначена всего' => ['count' => 0, 'details' => []],
                'Успешно реализ (опер.провед) всего' => ['count' => 0, 'details' => []],
                'Сумма Оплат консультации РУБ (всего)' => 0,
                'Очные' => 0,
                'Онлайн' => 0,
                'Сумма предоплат по операциям' => 0,
                'Сумма оплат операции' => 0,
                'Сумма оплат итого' => 0,
                'Конв. в цель' => 0,
                'Конв. в консульт' => 0,
                'ЗП за консультации' => 0,
                'Оплат операций для ЗП' => 0
            ];

            $leadsData = $leads->getLeadFilter($pipelineId, $leadsId);

            if ($leadsData->count() == 0) {
                ToolsLog::LogMessage('Class LeadsData Error fetching leads No content User ID: ' . $leadsId);
                return $report;
            }

            foreach ($leadsData as $lead) {
                $createdAt = $lead->getCreatedAt();
                $leadId = $lead->getId();
                $createdAtFormatted = date('Y-m-d H:i:s', $createdAt);
                $leadDetail = ['id' => $leadId, 'created_at' => $createdAtFormatted];

                // 1. Заявок в работе
                $takenToWorkDate = $leads->getCustomFieldValue($lead, 'taken_to_work');
                $takenToWorkDate = $takenToWorkDate != null ? strtotime($takenToWorkDate) : null;
                if ($takenToWorkDate >= $dateFrom && $takenToWorkDate <= $dateTo) {
                    $report['Заявок в работе']['count']++;
                    $report['Заявок в работе']['details'][] = $leadDetail;
                }

                // 2. Закрыто нереализ
                $unrealizedDate = $leads->getCustomFieldValue($lead, 'unrealized');
                $unrealizedDate = $unrealizedDate != null ? strtotime($unrealizedDate) : null;
                if ($unrealizedDate && $unrealizedDate >= $dateFrom && $unrealizedDate <= $dateTo &&
                    $createdAt >= $dateFrom && $createdAt <= $dateTo) {
                    $report['Закрыто нереализ']['count']++;
                    $report['Закрыто нереализ']['details'][] = $leadDetail;
                }

                // 3. Целевые
                $targetDate = $leads->getCustomFieldValue($lead, 'target');
                $targetDate = $targetDate != null ? strtotime($targetDate) : null;
                if ($targetDate && $targetDate >= $dateFrom && $targetDate <= $dateTo &&
                    $createdAt >= $dateFrom && $createdAt <= $dateTo) {
                    $report['Целевые']['count']++;
                    $report['Целевые']['details'][] = $leadDetail;
                }

                // 4. Консульт. назначена из целевых
                $consultationAppointedDate = $leads->getCustomFieldValue($lead, 'consultation_appointed');
                $consultationAppointedDate = $consultationAppointedDate != null ? strtotime($consultationAppointedDate) : null;
                if ($consultationAppointedDate && $consultationAppointedDate >= $dateFrom &&
                    $consultationAppointedDate <= $dateTo && $createdAt >= $dateFrom && $createdAt <= $dateTo) {
                    $report['Консульт. назначена из целевых']['count']++;
                    $report['Консульт. назначена из целевых']['details'][] = $leadDetail;
                }

                // 5-6. Консульт проведено (из целевых и всего)
                for ($i = 1; $i <= 3; $i++) {
                    $consultationHeldDate = $leads->getCustomFieldValue($lead, 'consultation_held_' . $i);
                    $consultationHeldDate = $consultationHeldDate != null ? strtotime($consultationHeldDate) : null;
                    $consultationPayment = $leads->getCustomFieldValue($lead, 'consultation_payment_' . $i);
                    if ($consultationPayment && $consultationHeldDate && $consultationHeldDate >= $dateFrom &&
                        $consultationHeldDate <= $dateTo && $createdAt >= $dateFrom && $createdAt <= $dateTo) {
                        $report['Консульт проведено из целевых']['count']++;
                        $report['Консульт проведено из целевых']['details'][] = $leadDetail;
                    }
                    if ($consultationPayment && $consultationHeldDate >= $dateFrom && $consultationHeldDate <= $dateTo) {
                        $report['Консульт проведено всего']['count']++;
                        $report['Консульт проведено всего']['details'][] = $leadDetail;
                        if ($consultationPayment) {
                            $report['Сумма Оплат консультации РУБ (всего)'] += $consultationPayment;
                            if ($consultationPayment == 7000 || $consultationPayment == 2500) {
                                $report['Очные'] += $consultationPayment;
                            } else {
                                $report['Онлайн'] += $consultationPayment;
                            }
                        }
                    }
                }

                // 7. Операций назначено из целевых
                $operationAppointedDate = $leads->getCustomFieldValue($lead, 'operation_appointed');
                $operationAppointedDate = $operationAppointedDate != null ? strtotime($operationAppointedDate) : null;
                $prepaymentAmount = $leads->getCustomFieldValue($lead, 'prepayment_amount');
                if ($operationAppointedDate && $prepaymentAmount && $operationAppointedDate >= $dateFrom &&
                    $operationAppointedDate <= $dateTo && $createdAt >= $dateFrom && $createdAt <= $dateTo) {
                    $report['Операций назначено из целевых']['count']++;
                    $report['Операций назначено из целевых']['details'][] = $leadDetail;
                }

                // 8. Операция назначена всего
                if ($operationAppointedDate && $prepaymentAmount && $operationAppointedDate >= $dateFrom && $operationAppointedDate <= $dateTo) {
                    $report['Операция назначена всего']['count']++;
                    $report['Операция назначена всего']['details'][] = $leadDetail;
                    $report['Сумма предоплат по операциям'] += $prepaymentAmount;
                }

                // 9. Успешно реализ (опер.провед) всего
                for ($i = 1; $i <= 3; $i++) {
                    $successfullyImplementedDate = $leads->getCustomFieldValue($lead, 'successfully_implemented_' . $i);
                    $successfullyImplementedDate = $successfullyImplementedDate != null ? strtotime($successfullyImplementedDate) : null;
                    $operationPayment = $leads->getCustomFieldValue($lead, 'operation_payment_' . $i);
                    if ($operationPayment && $successfullyImplementedDate >= $dateFrom && $successfullyImplementedDate <= $dateTo) {
                        $report['Успешно реализ (опер.провед) всего']['count']++;
                        $report['Успешно реализ (опер.провед) всего']['details'][] = $leadDetail;
                        if ($operationPayment) {
                            $report['Сумма оплат операции'] += $operationPayment;
                        }
                    }
                }
            }

            // Расчетные поля
            $report['Сумма оплат итого'] = $report['Сумма Оплат консультации РУБ (всего)'] + $report['Сумма оплат операции'];

            $report['Конв. в цель'] = $this->safeDiv(
                $report['Целевые']['count'] ?? 0,
                $report['Заявок в работе']['count'] ?? 0,
                2,
                true,
                0
            );

            $report['Конв. в консульт'] = $this->safeDiv(
                $report['Консульт. назначена из целевых']['count'] ?? 0,
                $report['Целевые']['count'] ?? 0,
                2,
                true,
                0
            );

            $report['ЗП за консультации'] = $report['Сумма Оплат консультации РУБ (всего)'] * 0.1;
            return $report;

        } catch (AmoCRMApiException $e) {
            ToolsLog::LogMessage("Class " . static::class . " Error fetching leads " . $e->getMessage());
            throw new Exception("Class " . static::class . ' Error fetching leads: ' . $e->getMessage());
        }
    }

    private function safeDiv($num, $den, int $precision = 2, bool $asPercent = true, $fallback = 0)
    {
        if (!is_numeric($num) || !is_numeric($den)) return $fallback;
        $num = (float)$num; $den = (float)$den;
        if ($den == 0.0) return $fallback;
        $res = $num / $den;
        if ($asPercent) $res *= 100.0;
        return round($res, $precision);
    }
}
?>