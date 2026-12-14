<?php namespace Matth\EventStack\Services\Common;

use Illuminate\Support\Str;
use Matth\EventStack\Services\Common\RabbitMq\RabbitMQ;

class RabbitMqLog
{
    use UsesRabbitMq;

    public static function log($msg, string $routing_key = "", string $guid = ""): void
    {
        $msg = "[" . date("Ymd-His T") . "] " . RabbitMQ::hostname() . ": " . $msg;

        self::sendRabbitMqEvent($msg, "x-eventstack-logs", $routing_key, [
            "guid"           => $guid,
            "timestamp_str"  => date("Y-m-d H:i:s T"),
            "timestamp_unix" => microtime(TRUE),
        ]);
    }

    public static function text(string $guid, string $msg, string $routing_key = "", string $override_origin = ""): void
    {
        $hostname = $override_origin ?: RabbitMQ::hostname();

        self::sendRabbitMqEvent($msg, "x-eventstack-logs", $routing_key, [
            "guid"           => $guid,
            "originator"     => $hostname,
            "timestamp_str"  => date("Y-m-d H:i:s T"),
            "timestamp_unix" => microtime(TRUE),
        ]);
    }

    public static function json(string $guid, array $array, string $routing_key = "", $override_origin = "", $exchange="x-eventstack-logs"): void
    {
        $hostname = $override_origin ?: RabbitMQ::hostname();
        $json     = json_encode($array);

        self::sendRabbitMqEvent($json, $exchange, $routing_key, [
            "guid"           => $guid,
            "originator"     => $hostname,
            "timestamp_str"  => date("Y-m-d H:i:s T"),
            "timestamp_unix" => microtime(TRUE),
        ]);
    }
}
