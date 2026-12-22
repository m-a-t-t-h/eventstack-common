<?php
namespace Matth\EventStack\Common\Concerns;

use Matth\EventStack\Common\Services\ArtisanListener;

trait SetsProcessName
{
    public function setProcessTitle($service_name): static
    {
        $process_name = "es-" . $service_name;

        $this->processTitle = $process_name;
        cli_set_process_title($process_name);

        ArtisanListener::printpid("process name set to $process_name");
        \Log::debug("Process name set to " . $process_name);

        return $this;
    }

    public static function printpid(string $msg): void
    {
        print date("H:i:s") . " " . posix_getpid() . " " . $msg . "\n";
    }
}
