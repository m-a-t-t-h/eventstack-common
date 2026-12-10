<?php

namespace Matth\EventStack\DTOs;

class MagicGuids
{
    // ---- A eventstack:supervisor process has just started
    //
    public const  SUPERVISOR_STARTED          = "01a256e1-06bd-72eb-8000-000000000001";
    public const  SUPERVISOR_INCOMING_REQUEST = "01a256e1-06bd-72eb-8000-000000000002";
    public const  SUPERVISOR_MISSING_GUID     = "01a256e1-06bd-72eb-8000-000000000003";

    public const  SUPERVISOR_THROWABLE        = "01a256e1-06bd-72FF-8000-000000000001";

    // ---- A eventstack:supervisor process has just started
    //
    public const HEARTBEAT_LISTENER_STARTED = "01a256e1-06bd-72eb-8001-000000000001";
    public const HEARTBEAT = "01a256e1-06bd-72eb-8002-000000000002";

    public const LISTEN_DUMP_STARTED = "01a256e1-06bd-72eb-8002-000000000001";
}
