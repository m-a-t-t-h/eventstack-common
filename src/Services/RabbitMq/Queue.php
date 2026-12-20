<?php namespace Matth\EventStack\Common\Services\RabbitMq;

use PhpAmqpLib\Wire\AMQPTable;
use ComLaude\Amqp\AmqpFactory;
use ComLaude\Amqp\Facades\Amqp;
use Matth\EventStack\Common\Services\EventStack;
use PhpAmqpLib\Exception\AMQPProtocolChannelException;

class Queue extends RabbitMQ
{
    protected string $name;
    protected string $queue_type = "classic";

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function exists(): bool
    {
        $exists = FALSE;
        try {
            $connection = $this->connect();
            $channel    = $connection->channel();
            $channel->queue_declare($this->name, TRUE);

            $exists = TRUE;
        }
        catch (AMQPProtocolChannelException $e) {
        }

        if ($channel) $channel->close();
        if ($connection) $connection->close();

        return $exists;
    }

    public function delete(): bool
    {
        if (!$this->exists()) return FALSE;

        try {
            $connection = $this->connect();
            $channel    = $connection->channel();
            $channel->queue_delete($this->name);
            $channel->close();

            return TRUE;
        }
        finally {
            $connection->close();
        }
    }

    public function purge()
    {
        if (!$this->exists()) return FALSE;

        try {
            $connection = $this->connect();
            $channel    = $connection->channel();
            $channel->queue_purge($this->name);
            $channel->close();

            return TRUE;
        }
        finally {
            $connection->close();
        }
    }

    public function create(): bool
    {
        if ($this->exists()) return FALSE;

        try {
            $connection = $this->connect();
            $channel    = $connection->channel();
            $channel->queue_declare(
                $this->name,
                FALSE,
                TRUE,
                FALSE,
                FALSE
            );

            $channel->close();

            return TRUE;
        }
        finally {
            $connection->close();
        }
    }

    public function listen(callable $callback, ?array $filters = [], $timeout = 0, $invocation_id = ""): bool
    {
        if (!$this->name) {
            throw new \Exception("name not defined");
        }
        if (!$this->exists()) {
            throw new \Exception("{$this->name} does not exist");
        }

        $verbose = FALSE;
        $argv    = $_SERVER['argv'];
        $argv[0] = basename($argv[0]);

        $f            = implode(' ', $argv);
        $consumer_tag = trim(`hostname`) . ":" . $f . ":" . posix_getpid() . ($invocation_id ? ":$invocation_id" : "");
        $args         = [
            'queue'            => $this->name,
            "consumer_tag"     => $consumer_tag . ":", // RabbitMQ appends its own hex ID immediately after this value; the trailing colon disambiguates it
            'host'             => env("RABBITMQ_HOST"),
            'port'             => env("RABBITMQ_PORT"),
            'username'         => env("RABBITMQ_USER"),
            'password'         => env("RABBITMQ_PASSWORD"),
            'vhost'            => env("RABBITMQ_VHOST"),
            'queue_properties' => ['x-queue-type' => ['S', $this->queue_type]],
        ];

        if ($timeout) {
            $args["timeout"] = $timeout;
            $args["persistent"]   = FALSE;

            print "Launched consumer $consumer_tag with timeout of $timeout\n";
        }

        $connection = AmqpFactory::create($args);

        $func = function ($message) use ($callback, $args, $verbose, $filters) {

            $properties  = $message->get_properties();
            $headers     = $properties['application_headers'] ?? NULL;
            $headers     = $headers instanceof AMQPTable ? $headers->getNativeData() : (array)$headers;
            $deliveryTag = $message->getDeliveryTag();
            $body        = $message->body;

            if ($headers) {
                if (array_key_exists("content_type", $headers) && $headers["content_type"] === "application/json") {
                    $body = json_decode($body, TRUE);
                }

                // ---- If the headers specify a target and it's not this drone, do nothing
                //
                if (array_key_exists("target", $headers) && $headers["target"] !== EventStack::hostname()) {
                    print EventStack::hostname() . " is ignoring a message intended for [" . $headers["target"] . "]\n";

                    return;
                }
            }

            if ($verbose) {
                print str_repeat("=", 80) . "\n";
                print "delivery_tag=" . $deliveryTag . "\n";
                foreach ($headers as $header => $value) {
                    print "$header=$value\n";
                }
                print str_repeat("-", 80) . "\n";
            }

            if (count($filters)) {

                $msg_guid = $headers["guid"] ?? NULL;

                // ---- A guid filter is set by the listener, but no guid is set in the message headers
                //
                if (!$msg_guid) {
                    print EventStack::hostname() . " is ignoring a message with no guid in headers\n";
                    print $body;

                    return;
                }

                // ---- A guid filter is set by the listener, but the message guid header does not match
                //
                if (!in_array($msg_guid, $filters)) return;
            }

            if (is_string($body)) {
                if (str_starts_with($body, '"') && str_ends_with($body, '"')) {
                    // Remove spurious opening and closing quotes, inserted from ... somewhere
                    $body = substr($body, 1, -1);
                }
            }

            try {
                $callback($body, $headers);
                Amqp::acknowledge($message, $args);
            }
            catch (\Throwable $e) {
                Amqp::acknowledge($message, $args);

                print "ERROR in queue listener: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
                print "\n";
                print "HEADERS\n";
                print str_repeat("=", 80) . "\n";
                foreach ($headers as $header => $value) {
                    print "$header=$value\n";
                }
                print str_repeat("-", 80) . "\n";
                print "\n";
                print_r($body);
                print "\n";
                exit(1);
            }

        };

        try {
            Amqp::consume($func, $args);
        }
        catch (\InvalidArgumentException $e) {
            if (str_contains($e->getMessage(), 'consumer tag is already registered')) {
                dd("jjksdhfslf");
            } else {
                throw $e;
            }
        }
        catch (\Exception $e) {
            print "ERROR: " . $e->getMessage() . "\n" . $e->getFile() . ":" . $e->getLine() . "\n";
            print $e->getCode() . "\n";
            print get_class($e) . "\n";
            print "\n\n";
            debug_print_backtrace();
            exit(1);
        }
        finally {
            $connection->disconnect();
        }

        return TRUE;
    }
}
