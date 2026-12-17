<?php namespace Matth\EventStack\Services\Common\EventStack;

use Illuminate\Support\Facades\Cache;
use Matth\EventStack\Services\Common\RabbitMqLog;

class EventStack
{
    public const SERVICESTARTUP_INIT = "initialising";
    public const SERVICESTARTUP_FAIL = "failed";
    public const SERVICESTARTUP      = "started";


    public static function hostname()
    {
        return trim(`hostname`);

        // @bug This caches the hostname of the first caller and returns that to subsequent callers
        return Cache::remember("hostname", now()->addDay(), function (): string {
            return trim(`hostname`);
        });
    }

    public static function logServiceStartup(string $service_guid, string $service, string $status, array $data = [])
    {
        RabbitMqLog::json($service_guid, ["event" => "startup", "service" => $service, "status" => $status, ...$data]);
    }

    public static function logServiceStartupFailure(string $service_guid, string $service, \Throwable $exception)
    {
        RabbitMqLog::json($service_guid, [
            "event"     => "startup",
            "service"   => $service,
            "status"    => "failure",
            "exception" => get_class($exception),
            "error"     => $exception->getMessage(),
            "file"      => $exception->getFile(),
            "line"      => $exception->getLine(),
        ]);
    }

    public static function generateGuid(): string
    {
        if (function_exists('com_create_guid') === TRUE)
            /** @phpstan-ignore-next-line */
            return trim(com_create_guid(), '{}');

        $data    = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function generateJobId(): string
    {
        return self::generateGuid();
    }
}
