<?php namespace Matth\EventStack\Common\Exceptions;

class EventStackException extends \Exception
{
    public function __construct(string $message = "", int $code = 0, ?Throwable $previous = NULL)
    {
        \Log::error($message . "in " . $this->getFile() . ":" . $this->getLine());

        parent::__construct($message, $code, $previous);
    }

}
