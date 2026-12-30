<?php namespace Matth\EventStack\Common;

use Illuminate\Support\ServiceProvider;
use Matth\EventStack\Common\Commands\ServicesList;
use Matth\EventStack\Common\Commands\SetupRabbitMQ;
use Matth\EventStack\Common\Commands\ServicePlacement;
use Matth\EventStack\Common\Commands\ListenDumpBroadcast;

class EventStackCommonProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ListenDumpBroadcast::class,
                SetupRabbitMQ::class,
                ServicePlacement::class,
                ServicesList::class,
            ]);
        }
    }

    public function register()
    {
        $this->app->bind("my.key", fn() => config("my.key", "1234"));
    }
}
