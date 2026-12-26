<?php namespace Matth\EventStack\Common\Commands;

use Matth\EventStack\Common\DTO\MagicGuids;
use Matth\EventStack\Common\Services\RabbitMq\Queue;
use Matth\EventStack\Common\Services\RabbitMq\Stream;
use Matth\EventStack\Common\Services\ArtisanListener;

/**
 * Dump all messages landing on the specified queue/stream
 */
class ListenDumpBroadcast extends ArtisanListener
{
    public const LOOP_TIMEOUT = 4;
    public const SERVICE_GUID = MagicGuids::LISTEN_DUMP;
    public string $service_name = "dump";

    protected $signature = "eventstack:listen:dump-broadcast { --queue=} {--stream=s-eventstack-logs} {--nojson} {--timeout=}";

    public function init()
    {
        $queue  = $this->option("queue");
        $stream = $this->option("stream");

        if (!$queue && !$stream) {
            $this->error("Must specify one or t'tother of --stream= or --queue=");
            exit(1);
        }
        if ($queue && $stream) {
            $this->error("Can specify only one of --stream= or --queue=");
            exit(1);
        }
        if ($queue) {
            $this->info("Listening for messages on queue $queue");
            $source = new Queue($queue);
            $what   = "--queue=$queue";
        }
        if ($stream) {
            $this->info("Listening for messages on stream $stream");
            $source = new Stream($stream);
            $what   = "--stream=$stream";
        }

        $this->source = $source;
    }

    public function onLoopRestart($first_run): bool
    {
        return FALSE;
    }

    public function onMessage(array $headers, mixed $payload, string $hostname)
    {
        if (array_key_exists("content_type", $headers)) {
            switch ($headers["content_type"]) {
                case "application/json":
                    if ($this->option("nojson")) return;
                    break;
            }
        }

        $output = "";
        $output .= $headers["timestamp_str"] . " ";
        $output .= $headers["guid"] . " ";
        $output .= $headers["hostname"] . " ";

        if (is_array($payload)) $payload = json_encode($payload);
        $output .= $payload;

        print $output . "\n";
    }
}
