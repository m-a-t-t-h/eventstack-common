<?php namespace Matth\EventStack\Common\DTO;

class ZabbixEventDTO
{
    public string $class;
    public string $alert_subject;
    public string $event_date;
    public string $event_severity;
    public string $event_time;
    public string $host_ip;
    public string $host_name;
    public string $item_name;
    public string $trigger_name;
    public string $trigger_status;

    public function __construct(array $payload)
    {
        $this->class          = __CLASS__;
        $this->item_name      = $payload["item_name"] ?? "(unknown)";
        $this->trigger_name   = $payload["trigger_name"] ?? "(unknown)";
        $this->alert_subject  = $payload["alert_subject"] ?? "(unknown)";
        $this->event_date     = $payload["event_date"] ?? "(unknown)";
        $this->event_time     = $payload["event_time"] ?? "(unknown)";
        $this->event_severity = $payload["event_severity"] ?? "(unknown)";
        $this->trigger_status = $payload["trigger_status"] ?? "(unknown)";
        $this->host_name      = $payload["host_name"] ?? "(unknown)";
        $this->host_ip        = $payload["host_ip"] ?? "(unknown)";
    }
}
