<?php

namespace App\Repository;

use App\Entity\City;
use App\Entity\Trip;
use App\Enum\TripStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trip>
 */
class TripRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trip::class);
    }

    /**
     * Published trips passing through $from on that day and reaching $to later.
     * Both cities may be intermediate stops. Trips already gone are left out.
     *
     * @return list<Trip>
     */
    public function search(City $from, City $to, \DateTimeImmutable $day, \DateTimeImmutable $now): array
    {
        $start = $day->setTime(0, 0);

        return $this->createQueryBuilder('trip')
            ->innerJoin('trip.stops', 'departure')
            ->innerJoin('trip.stops', 'arrival')
            ->andWhere('trip.status = :status')
            ->andWhere('departure.city = :from')
            ->andWhere('arrival.city = :to')
            ->andWhere('arrival.position > departure.position')
            ->andWhere('departure.scheduledAt >= :start')
            ->andWhere('departure.scheduledAt < :end')
            ->andWhere('departure.scheduledAt > :now')
            ->setParameter('status', TripStatus::Published)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('start', $start, Types::DATETIME_IMMUTABLE)
            ->setParameter('end', $start->modify('+1 day'), Types::DATETIME_IMMUTABLE)
            ->setParameter('now', $now, Types::DATETIME_IMMUTABLE)
            ->orderBy('departure.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
