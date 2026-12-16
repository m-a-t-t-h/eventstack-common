<?php namespace Matth\EventStack\DTOs;

class DTO
{
    public function toArray()
    {
        return json_decode(json_encode($this), true);
    }
}
