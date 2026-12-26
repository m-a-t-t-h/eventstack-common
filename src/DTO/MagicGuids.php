<?php namespace Matth\EventStack\Common\DTO;

class MagicGuids
{
    /**
     * GUID parts:
     *
     *      01a256e1-06bd-72EB      Magic number identifying an eventstack message. Collisions are possible, but unlikely.
     *      01a256e1-06bd-72FF      Magic number identifying an eventstack message representing an ERROR condition.
     *      -8000                   The component unique ID
     *      -000000000001           An identifier with meaning to the component, but conventions apply.
     *
     */
    //
    // ---- Component 8000:     artisan eventstack:supervisor
    //
    public const RABBITMQ       = "01a256e1-06bd-72eb-C0FE-000000f30000";
    public const RABBITMQ_QUEUE = "01a256e1-06bd-72eb-C0FE-000000f30001";
    //
    // ---- Component 8000:     artisan eventstack:supervisor
    //
    public const  SUPERVISOR                  = "01a256e1-06bd-72eb-8000-000000000000";
    public const  SUPERVISOR_RESTARTING       = "01a256e1-06bd-72eb-8000-000000000001";
    public const  SUPERVISOR_INCOMING_REQUEST = "01a256e1-06bd-72eb-8000-000000000010";
    public const  SUPERVISOR_MISSING_GUID     = "01a256e1-06bd-72eb-8000-F00000000011";
    public const  SUPERVISOR_WARNING          = "01a256e1-06bd-72FE-8000-F00000000000";
    public const  SUPERVISOR_THROWABLE        = "01a256e1-06bd-72FF-8000-F00000000000";

    // ---- Component 8002:     artisan eventstack:listen:dump
    //
    public const LISTEN_DUMP         = "01a256e1-06bd-72eb-8002-000000000000";
    public const LISTEN_DUMP_STARTED = "01a256e1-06bd-72eb-8002-000000000001";

    // ---- Component 8003:     reports/AptPackages
    //
    public const REPORT_APTPKGS_STARTED  = "01a256e1-06bd-72eb-8003-000000000001";
    public const REPORT_APTPKGS_STEP2    = "01a256e1-06bd-72eb-8003-000000000002";
    public const REPORT_APTPKGS_COMPLETE = "01a256e1-06bd-72eb-8003-000000000003";

    // ---- Component 8004:     artisan eventstack:listen:for-report-aptpackage
    //
    public const REPORT_APTPKGS_LISTENER_STARTING = "01a256e1-06bd-72eb-8004-000000000001";
    public const REPORT_APTPKGS_UPDATING          = "01a256e1-06bd-72eb-8004-000000000002";

    // ---- Component   8005:   eventstack-bridge-phonetrack
    //                  8006:   eventstack-bridge-websocketbroadcast
    //                  8007:   eventstack-system-heartbeats
    //                  8008:   eventstack-deployer-service
    //                  8009:   eventstack-system-queuerunner
    //                  800A:   eventstack-system-servicestatusupdates
}
