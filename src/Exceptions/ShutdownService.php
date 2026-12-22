<?php namespace Matth\EventStack\Common\Exceptions;

use Illuminate\Support\Facades\Log;

class ShutdownService extends EventStackException
{
    public function __construct(string $service, string $reason) {
        $this->message = "Shutting down service $service: $reason";
        Log::error("Error: " . $this->message);
    }
}
