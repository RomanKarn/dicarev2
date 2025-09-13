<?php

class ToolsLog
{
    private static string $logFile = __DIR__ . '/log.txt';

    public static function LogMessage($message, $data = null): void
    {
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

        file_put_contents(self::$logFile, $logContent, FILE_APPEND);
    }
}