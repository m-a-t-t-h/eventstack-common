<?php namespace Matth\EventStack\Common\DTO;

class HeartbeatDTO extends \Matth\EventStack\Common\DTO\BaseDTO
{
    public string $last_seen;
    public string $ip_addr;
    public string $uptime_str;
    public float  $uptime_raw;
    public float  $load_1m;
    public float  $load_5m;
    public float  $load_15m;
    public string $mem_total; // in bytes
    public string $mem_free;  // in bytes
}
