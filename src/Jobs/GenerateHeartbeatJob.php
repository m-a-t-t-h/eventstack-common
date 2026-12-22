<?php namespace Matth\EventStack\Common\Jobs;

use Matth\EventStack\Common\DTO\MagicGuids;
use Illuminate\Foundation\Queue\Queueable;
use Matth\EventStack\Common\DTO\HeartbeatDTO;
use Matth\EventStack\Common\DTO\EventStackEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Matth\EventStack\Common\Services\EventStack;
use Matth\EventStack\Common\Services\ArtisanListener;
use Matth\EventStack\System\Heartbeats\HeartbeatGuids;

/**
 *
 */
class GenerateHeartbeatJob implements ShouldQueue
{
    use Queueable;

    public string          $timestamp;
    public string          $hostname;
    public EventStackEvent $heartbeat;

    public function __construct()
    {
        $this->hostname = EventStack::hostname();

        // ---- Calculate string representation of uptime
        //
        $proc_uptime      = @file_get_contents('/proc/uptime');
        $proc_uptime      = explode(" ", $proc_uptime);
        $uptime_seconds   = $proc_uptime[0];
        $idletime_seconds = $proc_uptime[1];

        $uptime_days    = sprintf("% 3d", intdiv($uptime_seconds, 86400));
        $uptime_hours   = sprintf("%02d", intdiv($uptime_seconds % 86400, 3600));
        $uptime_minutes = sprintf("%02d", intdiv($uptime_seconds % 3600, 60));
        $uptime_seconds = sprintf("%02d", $uptime_seconds % 60);
        $uptime         = $uptime_days . "d " . $uptime_hours . "h " . $uptime_minutes . "m " . $uptime_seconds . "s";

        // ---- Determine primary IPv4 address
        //
        // @todo Optimise this into PHP instead of forking numerous forking bash processes
        $cmd     = 'ip -4 route get 1.1.1.1 | awk \'{for (i=1; i<=NF; i++) if ($i=="src") {print $(i+1); exit}}\'';
        $ip_addr = trim(`$cmd`);

        // ---- Extract load averages
        //
        $loadavg = @file_get_contents('/proc/loadavg');
        [$load_1m, $load_5m, $load_15m, $process, $last_pid] = explode(" ", $loadavg);

        // ---- Extract memory stats
        //
        $mem       = [];
        $mem_raw   = @file_get_contents('/proc/meminfo');
        $mem_lines = explode("\n", $mem_raw);


        foreach ($mem_lines as $i) {
            $parts = explode(":", $i);

            if (count($parts) === 2) {
                $mem[$parts[0]] = trim($parts[1]);
            }
        }

        $mem_total = (int)$mem["MemTotal"] * 1024;
        $mem_free  = (int)$mem["MemFree"] * 1024;

        $dto             = new HeartbeatDTO();
        $dto->uptime_raw = $proc_uptime[0];
        $dto->uptime_str = $uptime;
        $dto->load_1m    = $load_1m;
        $dto->load_5m    = $load_5m;
        $dto->load_15m   = $load_15m;
        $dto->ip_addr    = $ip_addr;
        $dto->mem_free   = $mem_free;
        $dto->mem_total  = $mem_total;
        $dto->last_seen = date("Y-m-d H:i:s");

        $this->heartbeat = new EventStackEvent("Heartbeat", $dto);
    }

    public function handle(): void
    {
        ArtisanListener::printpid("broadcasting heartbeat");
        $this->heartbeat->broadcast(HeartbeatGuids::HEARTBEAT, override_hostname: $this->hostname);
    }
}
