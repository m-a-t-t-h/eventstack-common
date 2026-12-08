<?php namespace Matth\EventStack\Events;

use Matth\EventStack\Services\UsesRabbitMq;
use Matth\EventStack\DTOs\ZabbixEventDto;

class ZabbixProblemEvent
{
    use UsesRabbitMq;

    public ZabbixEventDto $dto;
    public string         $summary;

    public function __construct(ZabbixEventDto $dto, string $output, string $topic)
    {
        $this->summary = "PROBLEM on " . $dto->host_name . ": " . $dto->alert_subject;
        $this->dto     = $dto;

        print date("Y-m-d H:i:s") . " " . $this->summary . "\n";

        $this->sendRabbitMqEvent($this, $output, $topic);
    }
}
