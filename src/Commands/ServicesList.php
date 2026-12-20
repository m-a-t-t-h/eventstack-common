<?php namespace Matth\EventStack\Common\Commands;

use Illuminate\Console\Command;
use Matth\EventStack\Common\Models\Services;
use Matth\EventStack\Common\Models\ServicePlacements;

class ServicesList extends Command
{
    protected $signature = "eventstack:system:services";

    public function handle()
    {
        $services = Services::orderBy("service")->get();

        foreach ($services as $service) {

            print $service["service"] . "\n";

            $placements = ServicePlacements::query()->where("service", $service["service"])->get();
            foreach ($placements as $p) {
                print "   " . $p["hostname"] . "\n";
            }
            print "\n";

        }

    }
}
