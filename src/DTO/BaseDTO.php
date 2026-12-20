<?php namespace Matth\EventStack\Common\DTO;

class BaseDTO
{
    public function toArray()
    {
        return json_decode(json_encode($this), true);
    }
}
