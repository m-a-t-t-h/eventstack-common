<?php namespace Matth\EventStack\DTOs;

use Matth\EventStack\Services\Common\RabbitMqLog;

class EventStackEvent
{
    public string $event;
    public DTO    $dto;

    public function __construct(string $event, DTO $dto)
    {
        $this->event = $event;
        $this->dto   = $dto;
    }

    public function broadcast(string $guid, string $override_hostname = "")
    {
        RabbitMqLog::json(guid: $guid, array: ["event"=>$this->event, "payload"=>$this->dto->toArray()], override_origin: $override_hostname);
    }
}
