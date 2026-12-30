<?php namespace Matth\EventStack\Common\DTO;

use Matth\EventStack\Common\Services\EventStack;
use Matth\EventStack\Common\Services\RabbitMqLog;
use Matth\EventStack\System\Heartbeats\HeartbeatGuids;

class EventStackEvent
{
    public string $event;
    public string $hostname;
    public array  $payload;
    public string $timestamp_str;
    public int    $timestamp_unix;

    public function __construct(string $event, $hostname, $payload)
    {
        // ---- Expect errors here if you tried invoking this with anything silly
        //
        if (!is_array($payload)) $payload = $payload->toArray();

        $this->event          = $event;
        $this->payload        = $payload;
        $this->hostname       = $hostname;
        $this->timestamp_unix = microtime(TRUE);
        $this->timestamp_str  = date("Y-m-d H:i:s", $this->timestamp_unix);
    }

    public function broadcastWith(): array
    {
        if (!$this->hostname) {
            dd(["Hostname missing", $this]);
        }

        return [
            "timestamp_str"  => $this->timestamp_str,
            "timestamp_unix" => $this->timestamp_unix,
            "event"          => $this->event,
            "hostname"       => $this->hostname,
            "payload"        => $this->payload,
        ];
    }

    public function broadcast(string $guid, string $override_hostname = "", $exchange = "")
    {
        // string $service_guid, string $service_name, string $service_status, string $drone, array $extra_event_data = []
        EventStack::logServiceStatus(HeartbeatGuids::HEARTBEAT, "heartbeat", json_encode($this->payload), $override_hostname);
//        RabbitMqLog::json(guid: $guid, array: $this->broadcastWith(), override_origin: $override_hostname, exchange: $exchange);
    }
}
