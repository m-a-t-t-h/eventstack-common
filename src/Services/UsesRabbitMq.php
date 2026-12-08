<?php namespace Matth\EventStack\Services;

use PhpAmqpLib\Wire\AMQPTable;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Connection\AMQPStreamConnection;

trait UsesRabbitMq
{
    private function _rabbitmq_connect()
    {
        $host  = $_ENV["RABBITMQ_HOST"];
        $port  = $_ENV["RABBITMQ_PORT"];
        $user  = $_ENV["RABBITMQ_USER"];
        $pass  = $_ENV["RABBITMQ_PASSWORD"];
        $vhost = $_ENV["RABBITMQ_VHOST"];

        $connection = new AMQPStreamConnection($host, $port, $user, $pass, $vhost);

        return $connection;
    }

    function sendRabbitMqEvent($event, string $exchange, string $routing_label)
    {
        $connection = $this->_rabbitmq_connect();
        $channel    = $connection->channel();
        $msg        = new AMQPMessage(json_encode($event));
        $channel->basic_publish($msg, $exchange, $routing_label);
        $channel->close();
        $connection->close();
    }

    public function listenForStreamEvent($stream, $from, $callback)
    {
        $connection = $this->_rabbitmq_connect();
        $channel    = $connection->channel();
        $channel->queue_declare($stream, TRUE);
        $channel->basic_qos(0, 100, FALSE);
        $arguments = new AMQPTable(['x-stream-offset' => $from]);

        $channel->basic_consume($stream,
            callback: function (AMQPMessage $message) use ($callback) {
                $body = $message->getBody();
                try {
                    $payload = json_decode($body, TRUE, 512, JSON_THROW_ON_ERROR);
                    $callback($payload);
                    $message->ack();
                }
                catch (\Throwable $e) {
                    print "ERROR: Could not parse JSON: " . $e->getMessage() . "\n";
                    $message->nack(TRUE);

                    return;
                }
            },
            arguments: $arguments,
        );

        try {
            while ($channel->is_consuming()) {
                $channel->wait();
            }
        }
        finally {
            $channel->close();
            $connection->close();
        }
    }
}
