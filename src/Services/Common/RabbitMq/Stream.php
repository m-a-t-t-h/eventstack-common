<?php

namespace Matth\EventStack\Services\Common\RabbitMq;


class Stream extends Queue
{
    protected string $queue_type = "stream";
}
