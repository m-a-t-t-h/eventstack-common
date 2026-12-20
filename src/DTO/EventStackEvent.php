<?php namespace Matth\EventStack\Common\DTO;

use Matth\EventStack\Common\Services\RabbitMqLog;

class EventStackEvent
{
    public string $event;
    public        $dto;

    public function __construct(string $event, $dto)
    {
        $this->event = $event;
        $this->dto   = $dto;
    }

    public function broadcast(string $guid, string $override_hostname = "")
    {
        RabbitMqLog::json(guid: $guid, array: ["event" => $this->event, "payload" => $this->dto->toArray()], override_origin: $override_hostname);
    }
}
