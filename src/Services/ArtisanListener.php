<?php namespace Matth\EventStack\Common\Services;

use Illuminate\Console\Command;
use Matth\EventStack\Common\Models\ServicePlacements;
use Matth\EventStack\Common\Exceptions\InvalidPlacementException;

class ArtisanListener extends Command
{
    use \Matth\EventStack\Common\Services\UsesRabbitMq;

    public string  $service_name;
    public string  $service_short_name;
    public int     $listen_timeout = 15;
    private string $assert_service_name;
    private string $assert_service_guid;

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
     * @throws \Exception
     */
    public function CanRunOn(string $hostname)
    {
        $placement = ServicePlacements::where("hostname", $hostname)
            ->where("service", $this->assert_service_name)
            ->whereNull("shutdown_commanded")
            ->first();

        if (!$placement) {
            EventStack::logServiceStartup($this->assert_service_guid, $this->assert_service_name, EventStack::SERVICESTARTUP_FAIL, $hostname, [
                "reason" => "not_scheduled",
            ]);

            ServicePlacements::where("hostname", $hostname)->where("service", $this->assert_service_name)->update(["shutdown_commanded" => null]);

            throw new InvalidPlacementException($hostname, $this->assert_service_name);
        }
    }
}
