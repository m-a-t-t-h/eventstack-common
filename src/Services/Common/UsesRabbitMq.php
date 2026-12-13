<?php namespace Matth\EventStack\Services\Common;

use PhpAmqpLib\Wire\AMQPTable;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Exception\AMQPIOException;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPConnectionClosedException;
use Matth\EventStack\Services\Common\RabbitMq\RabbitMQ;

trait UsesRabbitMq
{
    private static function _rabbitmq_connect($vhost = "")
    {
        $host  = env("RABBITMQ_HOST");
        $port  = env("RABBITMQ_PORT");
        $user  = env("RABBITMQ_USER");
        $pass  = env("RABBITMQ_PASSWORD");
        $vhost = $vhost ?: env("RABBITMQ_VHOST", "/");

        try {
            $connection = new AMQPStreamConnection($host, $port, $user, $pass, $vhost);
        }
        catch (AMQPIOException $e) {
            print "ERROR: Could not connect to host [$host]:[$port]\n";
            exit(1);
        }
        catch (AMQPConnectionClosedException $e) {
            $msg = $e->getMessage();
            print "ERROR: AMQPConnectionClosedException: $msg\n";
            print $e->getCode() . "\n";
            print get_class($e) . "\n";

            switch ($e->getCode()) {
                case 530:
                    print "vhost [$vhost] not found\n";
                    break;
                case 403:
                    print "authentication failed\n";
                    break;
            }

            exit(1);
        }
        catch (\Throwable $e) {
            print "ERROR: " . $e->getMessage() . "\n" . $e->getFile() . ":" . $e->getLine() . "\n";
            print $e->getCode() . "\n";
            print get_class($e) . "\n";
            exit(1);
        }

        return $connection;
    }

    public static function sendRabbitMqEvent($event, string $exchange, string $routing_label, array $headers = [])
    {
        try {
            $connection = self::_rabbitmq_connect();
            $channel    = $connection->channel();

            $msg = new AMQPMessage(json_encode($event, JSON_THROW_ON_ERROR), [
                    'content_type'  => 'application/json',
                    'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                ]
            );

            $headers["hostname"]      = RabbitMQ::hostname();
            $headers["content_type"]  = "application/json";
            $headers["content-type"]  = "application/json";
            $headers["timestamp_str"] = date("Y-m-d H:i:s");
            $msg->set('application_headers', new AMQPTable($headers));

            $channel->basic_publish($msg, $exchange, $routing_label);
        }
        catch (\Throwable $e) {
            print "ERROR: " . $e->getMessage() . "\n" . $e->getFile() . ":" . $e->getLine() . "\n";
            print $e->getCode() . "\n";
            print get_class($e) . "\n";
            exit(1);
        }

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
                $payload = $message->getBody();
                try {

                    // ---- Ensure the payload is json before decoding
                    //
                    if (array_key_exists("content_type", $headers) && $headers["content_type"] === "application/json") {
                        $payload = json_decode($payload, TRUE, 512, JSON_THROW_ON_ERROR);
                    }


                    $callback(
                        $payload,
                        $headers);
                    $message->ack();
                }
                catch (\Throwable $e) {
                    print "ERROR: Could not parse JSON: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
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
