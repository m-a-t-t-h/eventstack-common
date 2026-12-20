<?php namespace Matth\EventStack\Common\Events;

use Matth\EventStack\Common\DTO\ZabbixEventDTO;
use Matth\EventStack\Common\Services\UsesRabbitMq;

class ZabbixProblemEvent
{
    use UsesRabbitMq;

    public ZabbixEventDTO $dto;
    public string         $summary;

    public function __construct(ZabbixEventDTO $dto, string $output, string $topic)
    {
        $this->summary = "PROBLEM on " . $dto->host_name . ": " . $dto->alert_subject;
        $this->dto     = $dto;

        print date("Y-m-d H:i:s") . " " . $this->summary . "\n";

        $this->sendRabbitMqEvent($this, $output, $topic);
    }
}
