<?php namespace Matth\EventStack\Events;

use Matth\EventStack\DTOs\ZabbixEventDto;
use Matth\EventStack\Services\Common\UsesRabbitMq;

class ZabbixRecoveryEvent
{
    use UsesRabbitMq;

    public ZabbixEventDto $dto;
    public string         $summary;

    public function __construct(ZabbixEventDto $dto, string $output, string $topic)
    {
        $this->summary = "RECOVERY on " . $dto->host_name . ": " . $dto->alert_subject;
        $this->dto     = $dto;

        print date("Y-m-d H:i:s") . " " . $this->summary . "\n";

        $this->sendRabbitMqEvent($this, $output, $topic);
    }
}
