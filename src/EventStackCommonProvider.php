<?php namespace Matth\EventStack;

use Illuminate\Support\ServiceProvider;

class EventStackCommonProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                // @todo
            ]);
        }
    }
}
