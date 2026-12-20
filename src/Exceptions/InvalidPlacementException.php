<?php namespace Matth\EventStack\Common\Exceptions;


class InvalidPlacementException extends EventStackException
{
    public function __construct(string $hostname, string $service_name) {

        $this->message = "Service $service_name is not scheduled to run on host $hostname";
    }
}
