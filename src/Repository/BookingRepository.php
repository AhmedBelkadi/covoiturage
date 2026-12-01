<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Enum\BookingStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /** A confirmed booking of this passenger sharing at least one leg with $from → $to. */
    public function findOverlapping(User $passenger, TripStop $from, TripStop $to): ?Booking
    {
        return $this->createQueryBuilder('booking')
            ->innerJoin('booking.fromStop', 'boarding')
            ->innerJoin('booking.toStop', 'alighting')
            ->andWhere('booking.trip = :trip')
            ->andWhere('booking.passenger = :passenger')
            ->andWhere('booking.status = :status')
            ->andWhere('boarding.position < :last')
            ->andWhere('alighting.position > :first')
            ->setParameter('trip', $from->getTrip())
            ->setParameter('passenger', $passenger)
            ->setParameter('status', BookingStatus::Confirmed)
            ->setParameter('first', $from->getPosition())
            ->setParameter('last', $to->getPosition())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<Booking> every booking of this trip, in boarding order */
    public function findByTrip(Trip $trip): array
    {
        return $this->createQueryBuilder('booking')
            ->addSelect('passenger', 'boarding', 'alighting')
            ->innerJoin('booking.passenger', 'passenger')
            ->innerJoin('booking.fromStop', 'boarding')
            ->innerJoin('booking.toStop', 'alighting')
            ->andWhere('booking.trip = :trip')
            ->setParameter('trip', $trip)
            ->orderBy('boarding.position', 'ASC')
            ->addOrderBy('booking.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Booking> every booking of this passenger, latest boarding first */
    public function findByPassenger(User $passenger): array
    {
        return $this->createQueryBuilder('booking')
            ->addSelect('trip', 'boarding', 'alighting')
            ->innerJoin('booking.trip', 'trip')
            ->innerJoin('booking.fromStop', 'boarding')
            ->innerJoin('booking.toStop', 'alighting')
            ->andWhere('booking.passenger = :passenger')
            ->setParameter('passenger', $passenger)
            ->orderBy('boarding.scheduledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
