<?php namespace Matth\EventStack\Common\Exceptions;

use Illuminate\Support\Facades\Log;

class NoSuchQueue extends EventStackException
{
    public function __construct(string $queue_name) {
        $this->message = "Queue $queue_name does not exist";
        Log::error("Error: " . $this->message);
    }
}
