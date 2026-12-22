<?php namespace Matth\EventStack\Common\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Matth\EventStack\Common\Models\ServicePlacements;

class EventStack
{
    public const LOOP_INTERVAL        = 20;
    public const SERVICESTARTUP_INIT  = "initialising";
    public const SERVICESTARTUP_FAIL  = "failed";
    public const SERVICESTARTUP       = "running";
    public const STATUS_RELOADING     = "reloading";
    public const STATUS_REJECTED      = "rejected";
    public const STATUS_SHUTTING_DOWN = "shutting-down";
    public const STATUS_EXIT          = "exit";

    /**
     * Run a callback and redirect its output to `storage/logs/eventstack-$servicename.log`
     *
     * @param string   $service_name
     * @param callable $callback
     *
     * @return void
     */
    public static function redirectLogging(string $service_name, callable $callback)
    {

        // ---- Temporarily disable split logging
        $callback();

        return;

        //@unlink(storage_path("logs/eventstack-{$service_name}.log"));

        $original_driver = Log::getDefaultDriver();
        $channel         = $service_name . "_run_" . uniqid();
        config(["logging.channels.{$channel}" => ['level' => 'debug', 'driver' => 'single', 'replace_placeholders' => TRUE, 'path' => storage_path("logs/eventstack-{$service_name}.log")]]);
        Log::setDefaultDriver($channel);
        Log::debug("");
        Log::debug("Logging begins at " . date("Y-m-d H:i:s") . " for pid " . posix_getpid());

        $callback();

        Log::setDefaultDriver($original_driver);
        Log::forgetChannel($channel);
    }

    public static function hostname()
    {
        return trim(`hostname`);

        // @bug This caches the hostname of the first caller and returns that to subsequent callers
        return Cache::remember("hostname", now()->addDay(), function (): string {
            return trim(`hostname`);
        });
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

    public static function logServiceStartup(string $service_guid, string $service, string $status, string $hostname, array $extra_data = [])
    {
        Log::info("ServiceStatus: [$service] on [$hostname] status [$status]");
        ServicePlacements::where("hostname", $hostname)->where("service", $service)->update(["status" => $status]);

        $payload = [
            "hostname" => $hostname,
            "event"    => "startup",
            "service"  => $service,
            "status"   => $status,
            ...$extra_data,
        ];

        RabbitMqLog::json($service_guid, $payload, override_origin: $hostname);
        RabbitMqLog::json($service_guid, $payload, override_origin: $hostname, exchange: "x-eventstack-service-status");
    }

    public static function logPlacementRejected(string $service_guid, string $service_name, string $hostname)
    {
        ServicePlacements::where("hostname", $hostname)->where("service", $service_name)->update(["status" => EventStack::STATUS_REJECTED]);

        $args = [
            "hostname" => $hostname,
            "event"    => "service-status",
            "service"  => $service_name,
            "status"   => EventStack::STATUS_REJECTED,
        ];

        RabbitMqLog::json($service_guid, $args, override_origin: $hostname);
        RabbitMqLog::json($service_guid, $args, override_origin: $hostname, exchange: "x-eventstack-service-status");
    }

    public static function logServiceStartupFailure(string $service_guid, string $service, \Throwable $exception, string $hostname)
    {
        ServicePlacements::where("hostname", $hostname)->where("service", $service)->update(["status" => EventStack::SERVICESTARTUP_FAIL]);

        $args = [
            "hostname"  => $hostname,
            "event"     => "service-status",
            "service"   => $service,
            "status"    => EventStack::SERVICESTARTUP_FAIL,
            "exception" => get_class($exception),
            "error"     => $exception->getMessage(),
            "file"      => $exception->getFile(),
            "line"      => $exception->getLine(),
            "raw"       => json_decode(json_encode($exception), TRUE),
        ];

        RabbitMqLog::json($service_guid, $args, override_origin: $hostname);
        RabbitMqLog::json($service_guid, $args, override_origin: $hostname, exchange: "x-eventstack-service-status");
    }
}
