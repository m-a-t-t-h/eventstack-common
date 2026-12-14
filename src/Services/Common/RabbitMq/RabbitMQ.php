<?php namespace Matth\EventStack\Services\Common\RabbitMq;

use Illuminate\Support\Facades\Cache;
use PhpAmqpLib\Connection\AMQPStreamConnection;

class RabbitMQ
{
    public static function hostname()
    {
        return trim(`hostname`);
        return Cache::remember("hostname", now()->addDay(), function (): string {
            return trim(`hostname`);
        });
    }

    public static function generateGuid()
    {
        if (function_exists('com_create_guid') === TRUE)
            /** @phpstan-ignore-next-line  */
            return trim(com_create_guid(), '{}');

        $data    = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    protected function connect()
    {
        $host  = env("RABBITMQ_HOST");
        $port  = env("RABBITMQ_PORT");
        $user  = env("RABBITMQ_USER");
        $pass  = env("RABBITMQ_PASSWORD");
        $vhost = env("RABBITMQ_VHOST");

        $connection = new AMQPStreamConnection($host, $port, $user, $pass, $vhost);

        return $connection;
    }
}
