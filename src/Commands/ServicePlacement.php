<?php namespace Matth\EventStack\Common\Commands;

use Illuminate\Console\Command;
use Matth\EventStack\Common\Models\ServicePlacements;

class ServicePlacement extends Command
{
    protected $signature = "eventstack:system:service-placement {cmd=list} {--service=} {--drone=}";

    protected function commandList()
    {

        $service = $this->option("service");
        $drone   = $this->option("drone");

        $query = ServicePlacements::query();

        if ($service) $query->where("service", $service);
        if ($drone) $query->where("hostname", $drone);

        $list = $query->orderBy("hostname")->get();

        $cols = ["Hostname", "Service", "Status", "Up since"];
        $lines = [];
        foreach ($list as $item) {
            $lines[] = [$item->hostname, $item->service, $item->status, ""];
        }

        $this->table($cols, $lines);

        return NULL;
    }

    public function handle()
    {
        $command = $this->argument("cmd");
        if (!$command) $command = "list";

        switch ($command) {
            case "list":
                return $this->commandList();
            case "add":
                return $this->commandAdd();
            case "del":
                return $this->commandDel();
        }

        $this->warn("Unknown command [$command]");
        exit(1);

        $service = $this->argument("service");
        $drone   = $this->argument("drone");

        $this->info("Authorising service $service to run on drone $drone");

        $placement = ServicePlacements::where("hostname", $drone)->where("service", $service)->first();
        if ($placement) {
            $this->warn("Already authorised");
            exit;
        }

        ServicePlacements::create([
            "hostname" => $drone,
            "service"  => $service,
        ]);

        $this->info("Service scheduled");

    }
}
