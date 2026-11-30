<?php

namespace App\Enum;

enum CancelledBy: string
{
    case Passenger = 'passenger';
    case Driver = 'driver';
}
