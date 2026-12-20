<?php namespace Matth\EventStack\Common\Services;

use Illuminate\Support\Facades\Cache;

class EventStack
{
    public const LOOP_INTERVAL       = 20;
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

    public static function logPlacementRejected(string $service_guid, string $service_name, string $hostname)
    {
        EventStack::logServiceStartup($service_guid, $service_name, "rejected", $hostname, [
            "error" => "Placement of " . $service_name . " rejected on " . $hostname,
        ]);
    }

    public static function logServiceStartup(string $service_guid, string $service, string $status, string $hostname, array $data = [])
    {
        RabbitMqLog::json($service_guid, ["event" => "startup", "service" => $service, "status" => $status, ...array_merge($data, ["drone" => $hostname])], override_origin: $hostname);
    }

    public static function logServiceStartupFailure(string $service_guid, string $service, \Throwable $exception, string $hostname)
    {
        RabbitMqLog::json($service_guid, [
            "event"     => "startup",
            "service"   => $service,
            "status"    => "failure",
            "hostname"  => $hostname,
            "exception" => get_class($exception),
            "error"     => $exception->getMessage(),
            "file"      => $exception->getFile(),
            "line"      => $exception->getLine(),
        ], override_origin: $hostname);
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
