<?php namespace Matth\EventStack\Common\Exceptions;

use Illuminate\Support\Facades\Log;

class ReverbServerDown extends EventStackException
{
    public function __construct() {

        $this->message = "Could not connect to reverb server at " . config("REVERB_HOST");
        Log::error("Error: " . $this->message);
    }
}
