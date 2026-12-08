<?php namespace Matth\EventStack\Services\Common;

use PhpAmqpLib\Wire\AMQPTable;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Connection\AMQPStreamConnection;

trait UsesRabbitMq
{
    private static function _rabbitmq_connect()
    {
        $host  = env("RABBITMQ_HOST");
        $port  = env("RABBITMQ_PORT");
        $user  = env("RABBITMQ_USER");
        $pass  = env("RABBITMQ_PASSWORD");
        $vhost = env("RABBITMQ_VHOST");

        $connection = new AMQPStreamConnection($host, $port, $user, $pass, $vhost);

        return $connection;
    }

    public static function sendRabbitMqEvent($event, string $exchange, string $routing_label, array $headers = [])
    {
        $connection = self::_rabbitmq_connect();
        $channel    = $connection->channel();

        $msg = new AMQPMessage(
            json_encode($event, JSON_THROW_ON_ERROR), [
                'content_type'  => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ]
        );

        $msg->set('application_headers', new AMQPTable($headers));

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
                $headers = $message->get('application_headers')?->getNativeData() ?? [];
                $payload    = $message->getBody();
                try {

                    // ---- Ensure the payload is json before decoding
                    //
                    if (array_key_exists("content_type", $headers) && $headers["content_type"] === "application/json") {
                        $payload = json_decode($payload, TRUE, 512, JSON_THROW_ON_ERROR);
                    }
                    $callback($payload, $headers);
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
