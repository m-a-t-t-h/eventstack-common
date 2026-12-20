<?php namespace Matth\EventStack\Common\Services\RabbitMq;

class Stream extends Queue
{
    protected string $queue_type = "stream";
}
