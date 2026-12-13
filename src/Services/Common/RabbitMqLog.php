<?php namespace Matth\EventStack\Services\Common;

use Illuminate\Support\Str;

class RabbitMqLog
{
    use UsesRabbitMq;

    public static function log($msg, string $routing_key = "", string $guid = ""): void
    {
        $msg = "[" . date("Ymd-His T") . "] " . trim(`hostname`) . ": " . $msg;

        self::sendRabbitMqEvent($msg, "x-eventstack-logs", $routing_key, [
            "guid"           => $guid,
            "timestamp_str"  => date("Y-m-d H:i:s T"),
            "timestamp_unix" => microtime(TRUE),
        ]);
    }

    public static function guid(string $guid, string $msg, string $routing_key = "", $override_origin = ""): void
    {
        $hostname = $override_origin ?: trim(`hostname`);

        if (Str::startsWith($msg, "[") || Str::startsWith($msg, "{")) {
        } else {
            $msg = ["msg" => $msg];
            $msg = json_encode($msg);
        }

        self::sendRabbitMqEvent($msg, "x-eventstack-logs", $routing_key, [
            "guid"           => $guid,
            "originator"     => $hostname,
            "timestamp_str"  => date("Y-m-d H:i:s T"),
            "timestamp_unix" => microtime(TRUE),
        ]);

        print $msg . "\n";
    }
}
