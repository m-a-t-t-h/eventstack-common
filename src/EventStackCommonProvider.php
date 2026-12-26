<?php namespace Matth\EventStack\Common;

use Illuminate\Support\ServiceProvider;

class EventStackCommonProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Matth\EventStack\Common\Commands\ListenDumpBroadcast::class,
                \Matth\EventStack\Common\Commands\ServicePlacement::class,
                \Matth\EventStack\Common\Commands\ServicesList::class,
            ]);
        }

        // ---- Register listeners for queue:work
    }
}
