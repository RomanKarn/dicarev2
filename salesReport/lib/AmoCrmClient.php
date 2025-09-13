<?php

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Client\LongLivedAccessToken;
use AmoCRM\Exceptions\AmoCRMApiException;

//require '../../vendor/autoload.php';
//require_once __DIR__ . '/ToolsLog.php';
class AmoCrmClient
{
    private $apiClient;

    public function __construct($subdomain, $accessToken)
    {
        try {
            $apiClient = new AmoCRMApiClient();
            $longLivedAccessToken = new LongLivedAccessToken($accessToken);

            $apiClient->setAccessToken($longLivedAccessToken)
                ->setAccountBaseDomain($subdomain);
            $this->apiClient = $apiClient;
            ToolsLog::LogMessage("Webhook initialized successfully");
        } catch (AmoCRMApiException $e) {
            ToolsLog::LogMessage("Class " . static::class . " API initialization error " . $e->getMessage());
            exit;
        }
    }

    public function GetClient(): AmoCRMApiClient
    {
        return $this->apiClient;
    }

}
?>