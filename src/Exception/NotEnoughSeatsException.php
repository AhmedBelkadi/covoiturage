<?php

namespace App\Exception;

final class NotEnoughSeatsException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Il ne reste pas assez de places sur ce trajet.');
    }
}
