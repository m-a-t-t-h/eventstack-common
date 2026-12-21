<?php namespace Matth\EventStack\Common\Exceptions;

use Illuminate\Support\Facades\Log;

class InvalidPlacementException extends EventStackException
{
    public function __construct(string $hostname, string $service_name) {

        $this->message = "Service $service_name is not scheduled to run on host $hostname";
        Log::error("Error: " . $this->message);
    }
}
