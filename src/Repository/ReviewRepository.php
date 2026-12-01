<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\User;
use App\Rating\RatingSummary;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /** @return list<Review> what others wrote about this member, newest first */
    public function findReceived(User $member): array
    {
        return $this->createQueryBuilder('review')
            ->addSelect('booking', 'trip', 'author')
            ->innerJoin('review.booking', 'booking')
            ->innerJoin('booking.trip', 'trip')
            ->innerJoin('review.author', 'author')
            ->andWhere('review.target = :member')
            ->setParameter('member', $member)
            ->orderBy('review.createdAt', 'DESC')
            ->addOrderBy('review.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return array<int, Review> the reviews written by this member, keyed by booking id */
    public function findByAuthorKeyedByBooking(User $author): array
    {
        $reviews = [];

        foreach ($this->findBy(['author' => $author]) as $review) {
            $reviews[$review->getBooking()->getId()] = $review;
        }

        return $reviews;
    }

    /**
     * Marks received as a driver, in one query for a whole list of drivers.
     *
     * @param list<User> $drivers
     *
     * @return array<int, RatingSummary> keyed by user id; a driver without review is absent
     */
    public function driverRatings(array $drivers): array
    {
        if ([] === $drivers) {
            return [];
        }

        $rows = $this->createQueryBuilder('review')
            ->select('IDENTITY(review.target) AS userId', 'AVG(review.rating) AS mean', 'COUNT(review.id) AS total')
            ->innerJoin('review.booking', 'booking')
            ->innerJoin('booking.trip', 'trip')
            // The member was the driver of that trip, not one of its passengers.
            ->andWhere('trip.driver = review.target')
            ->andWhere('review.target IN (:drivers)')
            ->setParameter('drivers', array_map(static fn (User $driver): ?int => $driver->getId(), $drivers), ArrayParameterType::INTEGER)
            ->groupBy('review.target')
            ->getQuery()
            ->getArrayResult();

        $ratings = [];

        foreach ($rows as $row) {
            $ratings[(int) $row['userId']] = new RatingSummary((int) $row['total'], (float) $row['mean']);
        }

        return $ratings;
    }
}
