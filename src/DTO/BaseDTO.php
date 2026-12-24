<?php namespace Matth\EventStack\Common\DTO;

class BaseDTO
{
    public ?\Exception $exception;
    public ?string     $error;
    public ?string     $file;
    public ?string     $line;

    public function populate(array $input): self
    {
        foreach ($input as $k => $v) if (property_exists($this, $k)) $this->$k = $v;

        return $this;
    }

    public function toArray(): array
    {
        return json_decode(json_encode($this), TRUE);
    }
}
