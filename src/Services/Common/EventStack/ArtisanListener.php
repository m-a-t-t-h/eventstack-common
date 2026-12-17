<?php namespace Matth\EventStack\Services\Common\EventStack;

use Illuminate\Console\Command;
use Matth\EventStack\Exceptions\InvalidPlacementException;
use Matth\EventStack\Services\Common\Models\ServicePlacements;

class ArtisanListener extends Command
{
    use \Matth\EventStack\Services\Common\UsesRabbitMq;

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
        $placement = ServicePlacements::where("hostname", $hostname)->where("service", $this->assert_service_name)->first();
        if (!$placement) {
            EventStack::logServiceStartup($this->assert_service_guid, $this->assert_service_name, EventStack::SERVICESTARTUP_FAIL, [
                "reason"=>"not_scheduled"
            ]);
            throw new InvalidPlacementException($hostname, $this->assert_service_name);
        }
    }
}
