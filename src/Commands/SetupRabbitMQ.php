<?php namespace Matth\EventStack\Common\Commands;

use PhpAmqpLib\Wire\AMQPTable;
use Illuminate\Console\Command;
use Illuminate\Console\Attributes\Signature;
use Matth\EventStack\Common\Services\UsesRabbitMq;

/**
 * Set up the RabbitMQ exchanges, queues and streams
 *
 */
class SetupRabbitMQ extends Command
{
    use UsesRabbitMq;

    protected $signature = "eventstack:system:setup-rabbitmq";

    public function handle()
    {
        if (!isset($_ENV["RABBITMQ_USER"])) {
            print "ERROR: Not configured. Please set up .env first.\n";
            exit(1);
        }

        $connection = $this->_rabbitmq_connect(vhost: "/");
        $channel    = $connection->channel();

        $channel->queue_delete("q-drone-status");
        $channel->queue_delete("q-eventstack-logs");
        $channel->queue_delete("q-eventstack-service-status");
        $channel->queue_delete("s-android-gps");
        $channel->queue_delete("s-commands");
        $channel->queue_delete("s-eventstack-logs");
        $channel->queue_delete("s-zabbix-events");
        $channel->queue_delete("s-zabbix-raw");

        $channel->exchange_delete("x-android-gps");
        $channel->exchange_delete("x-drone-status");
        $channel->exchange_delete("x-eventstack-command-requests");
        $channel->exchange_delete("x-eventstack-logs");
        $channel->exchange_delete("x-eventstack-service-status");
        $channel->exchange_delete("x-zabbix-events");
        $channel->exchange_delete("x-zabbix-webhook");



        $channel->exchange_declare("x-android-gps", type: "fanout", durable: TRUE, auto_delete: FALSE);
        $channel->exchange_declare("x-drone-status", type: "fanout", durable: TRUE, auto_delete: FALSE);
        $channel->exchange_declare("x-eventstack-command-requests", type: "fanout", durable: TRUE, auto_delete: FALSE);
        $channel->exchange_declare("x-eventstack-logs", type: "fanout", durable: TRUE, auto_delete: FALSE);
        $channel->exchange_declare("x-eventstack-service-status", type: "fanout", durable: TRUE, auto_delete: FALSE);
        $channel->exchange_declare("x-zabbix-events", type: "fanout", durable: TRUE, auto_delete: FALSE);
        $channel->exchange_declare("x-zabbix-webhook", type: "fanout", durable: TRUE, auto_delete: FALSE);



        $channel->queue_declare("q-eventstack-service-status", durable: true, auto_delete: false);
        $channel->queue_bind("q-eventstack-service-status", "x-eventstack-service-status");

        $channel->queue_declare("q-eventstack-logs", durable: TRUE);
        $channel->queue_bind("q-eventstack-logs", "x-eventstack-logs");

        $channel->queue_declare("s-commands", FALSE, TRUE, FALSE, FALSE, FALSE, new AMQPTable(['x-queue-type' => 'stream']));
        $channel->queue_bind("s-commands", "x-eventstack-command-requests");

        $channel->queue_declare("s-eventstack-logs", FALSE, TRUE, FALSE, FALSE, FALSE, new AMQPTable(['x-queue-type' => 'stream']));
        $channel->queue_bind("s-eventstack-logs", "x-eventstack-logs");

        $channel->queue_declare("s-zabbix-events", durable: TRUE);
        $channel->queue_bind("s-zabbix-events", "x-zabbix-events");

        $channel->queue_declare("s-zabbix-raw", FALSE, TRUE, FALSE, FALSE, FALSE, new AMQPTable(['x-queue-type' => 'stream']));
        $channel->queue_bind("s-zabbix-raw", "x-zabbix-webhook");

        $channel->queue_declare("s-drone-status", FALSE, TRUE, FALSE, FALSE, FALSE, new AMQPTable(['x-queue-type' => 'stream']));
        $channel->queue_bind("s-drone-status", "x-drone-status");

        $channel->queue_declare("s-android-gps", FALSE, TRUE, FALSE, FALSE, FALSE, new AMQPTable(['x-queue-type' => 'stream']));
        $channel->queue_bind("s-android-gps", "x-android-gps");
    }
}
