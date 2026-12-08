<?php namespace Matth\EventStack\Services\Common;

class RabbitMqLog
{
    use UsesRabbitMq;

    public static function log($msg, string $routing_key = "", string $guid = "")
    {
        $msg = "[" . date("Ymd-His T") . "] " . trim(`hostname`) . ": " . $msg;

        self::sendRabbitMqEvent($msg, "x-eventstack-logs", $routing_key, [
            "guid"           => $guid,
            "timestamp_str"  => date("Y-m-d H:i:s T"),
            "timestamp_unix" => microtime(TRUE),
        ]);
    }
}
