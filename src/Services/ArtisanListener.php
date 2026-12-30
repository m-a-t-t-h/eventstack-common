<?php namespace Matth\EventStack\Common\Services;

use Log;
use Throwable;
use Exception;
use AllowDynamicProperties;
use Illuminate\Console\Command;
use Matth\EventStack\Common\DTO\MagicGuids;
use Matth\EventStack\Common\Models\ServicePlacements;
use Matth\EventStack\Common\Concerns\SetsProcessName;
use Matth\EventStack\Common\Exceptions\ShutdownService;
use Matth\EventStack\Common\Exceptions\RuntimeExceeded;
use Matth\EventStack\Common\Exceptions\InvalidPlacementException;

#[AllowDynamicProperties] abstract class ArtisanListener extends Command
{
    use UsesRabbitMq;
    use SetsProcessName;

    public string    $service_name;
    public string    $service_short_name;
    public ?int      $listen_timeout = NULL;
    private string   $assert_service_name;
    private string   $assert_service_guid;
    protected string $hostname;

    abstract protected function init();

    abstract protected function onMessage(array $headers, mixed $payload, string $hostname);

    /**
     * Set the name of the service to assert that it CanRunOn() this node
     *
     * This little contrivance is just for DX - the call looks like:
     *
     *          $this->assertThat($this->service_name)->CanRunOn($hostname);
     *
     * Nice and easy to parse and understand.
     *
     * @param string $service
     *
     * @return $this
     */
    public function assertThat(string $service, string $service_guid)
    {
        $this->assert_service_name = $service;
        $this->assert_service_guid = $service_guid;

        return $this;
    }

    /**
     * Assert this service is assigned to this drone node
     *
     * @param string $hostname
     *
     * @return void
     * @throws Exception
     */
    public function CanRunOn(string $hostname)
    {
        try {
            $placement = ServicePlacements::where("hostname", $hostname)
                ->where("service", $this->assert_service_name)
                ->whereNull("shutdown_commanded")
                ->first();
        }
        catch (Throwable $e) {
            print "ERROR (10): " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";

            return;
        }

        if (!$placement) {
            EventStack::logServiceStatus($this->assert_service_guid, $this->assert_service_name, EventStack::SERVICESTARTUP_FAIL, $hostname, [
                "reason" => "not_scheduled",
            ]);

            ServicePlacements::where("hostname", $hostname)->where("service", $this->assert_service_name)->update(["shutdown_commanded" => NULL]);

            throw new InvalidPlacementException($hostname, $this->assert_service_name);
        }
    }

    public function handle()
    {
        $loopctr              = 0;
        $exit                 = FALSE;
        $hostname             = trim(`hostname`);
        $this->hostname       = $hostname;
        $this->listen_timeout = $this->option("timeout");

        $this->setProcessTitle($this->service_name);
        $this->registerSignalHandlers();

        EventStack::logServiceStatus(static::SERVICE_GUID, $this->service_name, EventStack::SERVICESTARTUP_INIT, drone: $hostname);

        // ---- Allow the caller to do any of its own required initialisation
        //
        $this->init();

        // ---- Run the event loop until $exit is set
        //
        while (!$exit) {
            $loopctr++;

            $this->registerSignalHandlers();
            $exit = $this->invokeCallerLoopHandler();

            if ($this->listen_timeout) {
                //
                // ---- Set a signal alarm to fire every $timeout seconds
                //
                //      This raises the RuntimeExceeded exception which is caught in higher code to act as a clock tick
                //
                pcntl_async_signals(TRUE);
                pcntl_signal(SIGALRM, static function (): void { throw new RuntimeExceeded(); });
                pcntl_alarm($this->listen_timeout);
            }

            try {
                $this->assertThat($this->service_name, static::SERVICE_GUID)->CanRunOn($hostname);
                $this->eventloop();
                EventStack::logServiceStatus(static::SERVICE_GUID, $this->service_name, EventStack::STATUS_RELOADING, drone: $hostname);
            }

            catch (RuntimeExceeded $e) {
            }

            catch (ShutdownService $e) {
                print "<------ 2 ShutdownService exception\n";
                // @todo Add a broadcast event here to capture ctrl-c terminations
                $exit = TRUE;
            }
            catch (InvalidPlacementException $e) {
                $this->warn($e->getMessage());
                $exit = TRUE;
            }
            catch (Throwable $e) {
                $this->warn("ERROR (8): " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                EventStack::logServiceStatusFailure(static::SERVICE_GUID, $this->service_name, $e, drone: $hostname);
                $exit = TRUE;
            }
        }

        EventStack::logServiceStatus(static::SERVICE_GUID, $this->service_name, EventStack::STATUS_EXIT, drone: $hostname);
        $this->info("Exit");
    }

    protected function registerSignalHandlers()
    {
        $hostname     = $this->hostname;
        $service_name = $this->service_name;

        // ---- Listen for SIGINT and SIGTERM signals generated by supervisord and ctrl-c and shutdown gracefully
        //
        $handleShutdown = function (int $signal) use (&$shutdownRequested, $hostname, $service_name): void {
            $shutdownRequested = TRUE;
            print "\n" . date("H:i:s") . " " . posix_getpid() . " shutting down $service_name on signal $signal\nwaiting for all tasks to complete ...\n";
            EventStack::logServiceStatus(static::SERVICE_GUID, $service_name, EventStack::STATUS_SHUTTING_DOWN, $hostname);
            throw new ShutdownService($service_name, "Caught shutdown signal");
        };
        pcntl_async_signals(TRUE);
        pcntl_signal(SIGINT, $handleShutdown);
        pcntl_signal(SIGTERM, $handleShutdown);
    }

    private function invokeCallerLoopHandler($is_first = FALSE): bool
    {
        $exit = FALSE;

        self::printpid("-------- loop restarting - [" . $this->service_name . "] - [" . $this->listen_timeout . "]");

        if (method_exists($this, "onLoopRestart")) {
            $exit = $this->onLoopRestart($is_first);
        }

        return $exit;
    }

    private function eventloop()
    {
        // ---- The first thing we do is to prepare to handle the shutting the process down.
        //      Very responsible, eh?
        //
        $hostname          = $this->hostname;
        $service_name      = $this->service_name;
        $shutdownRequested = FALSE;

        while (!$shutdownRequested) {
            EventStack::logServiceStatus(static::SERVICE_GUID, $this->service_name, EventStack::SERVICESTARTUP, $hostname);

            if (isset($this->source)) {
                $this->source->listen(
                    function ($payload, $headers) use ($hostname, &$shutdownRequested) {
                        $this->assertThat($this->service_name, static::SERVICE_GUID)->CanRunOn($hostname);

                        if (method_exists($this, "onMessage")) {
                            $status = $this->onMessage($headers, $payload, $hostname);
                            if ($status === EventStack::STATUS_EXIT) {
                                $shutdownRequested = TRUE;
                            }
                        } else {
                            print "(" . $this->service_name . " does not defined onMessage)\n";
                            Log::error(static::class . " does not define onMessage\n");
                        }
                    }, timeout: $this->listen_timeout);
            } else {
                $this->invokeCallerLoopHandler();
            }

            if (!$shutdownRequested) {
                EventStack::logServiceStatus(MagicGuids::SUPERVISOR_RESTARTING, $this->service_name, EventStack::STATUS_RELOADING, $hostname);
            }
        }
    }
}
