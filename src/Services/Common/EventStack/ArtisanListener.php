<?php namespace Matth\EventStack\Services\Common\EventStack;

use Illuminate\Console\Command;

class ArtisanListener extends Command
{
    public string $service_name;
    public string $service_short_name;
    public int    $listen_timeout = 15;

}
