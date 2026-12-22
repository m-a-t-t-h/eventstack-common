#!/usr/local/bin/php
<?php namespace Matth\EventstackFeedZabbix;

require_once("vendor/autoload.php");

use Throwable;
use Dotenv\Dotenv;
use Matth\EventstackFeedZabbix\DTOs\ZabbixEventDto;
use Matth\EventstackFeedZabbix\Services\UsesRabbitMq;
use Matth\EventstackFeedZabbix\Events\ZabbixProblemEvent;
use Matth\EventstackFeedZabbix\Events\ZabbixRecoveryEvent;

class Main
{
    use UsesRabbitMq;

    public function run(): void
    {
        if (!isset($_ENV["RABBITMQ_USER"])) {
            print "ERROR: Not configured. Please set up .env first.\n";
            exit(1);
        }
        $input  = $_ENV["INPUT_STREAM"];
        $offset = $_ENV["INPUT_STREAM_OFFSET"];
        $output = $_ENV["OUTPUT_EXCHANGE"];
        $topic  = $_ENV["OUTPUT_TOPIC"];

        print "Listening for events on [$input]\n";

        $this->listenForStreamEvent($input, $offset, function (array $payload) use ($output, $topic): void {
            try {
                $dto = new ZabbixEventDto($payload);

                switch ($dto->trigger_status) {
                    case "PROBLEM":
                        new ZabbixProblemEvent($dto, $output, $topic);
                        break;

                    case "OK":
                        new ZabbixRecoveryEvent($dto, $output, $topic);
                        break;

                }
            }
            catch (Throwable $e) {
                print "ERROR (1): Processing failed: " . $e->getMessage() . "\n";
            }
        });
    }
}

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$app = new Main();
$app->run();

exit;
