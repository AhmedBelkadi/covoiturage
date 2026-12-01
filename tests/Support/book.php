<?php

/*
 * Books one seat from a separate PHP process, to reproduce simultaneous purchases.
 * Arguments: passenger id, trip id, start time (Unix timestamp with microseconds).
 * Exit code: 0 = booked, 2 = no seat left, 3 = refused by another rule.
 */

use App\Entity\Trip;
use App\Entity\User;
use App\Exception\NotEnoughSeatsException;
use App\Kernel;
use App\Service\BookingService;

require dirname(__DIR__).'/bootstrap.php';

[, $passengerId, $tripId, $startAt] = $argv;

$kernel = new Kernel('test', true);
$kernel->boot();
$entityManager = $kernel->getContainer()->get('doctrine')->getManager();

$passenger = $entityManager->find(User::class, (int) $passengerId);
$trip = $entityManager->find(Trip::class, (int) $tripId);
$from = $trip->getStops()->first();
$to = $trip->getStops()->last();

// Every process waits for the same instant, then they all try at once.
while (microtime(true) < (float) $startAt) {
    usleep(500);
}

try {
    (new BookingService($entityManager))->book($passenger, $from, $to, 1);
    exit(0);
} catch (NotEnoughSeatsException) {
    exit(2);
} catch (\DomainException) {
    exit(3);
}
