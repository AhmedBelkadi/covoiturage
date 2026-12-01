<?php

namespace App\DataFixtures;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Service\BookingService;
use App\Service\CancellationService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Demo data. Dates are relative to today, and bookings go through the same
 * services as the application, so seat counters are always consistent.
 */
class AppFixtures extends Fixture
{
    public const PASSWORD = 'demo1234';

    /** Coordinates are written here so that loading demo data calls no external API. */
    private const CITIES = [
        'Agadir' => [30.4278, -9.5981],
        'Casablanca' => [33.5731, -7.5898],
        'El Jadida' => [33.2316, -8.5007],
        'Essaouira' => [31.5085, -9.7595],
        'Marrakech' => [31.6295, -7.9811],
        'Rabat' => [34.0209, -6.8416],
        'Safi' => [32.2994, -9.2372],
        'Taroudant' => [30.4703, -8.8770],
        'Tiznit' => [29.6974, -9.7316],
    ];

    /** @var array<string, City> */
    private array $cities = [];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly BookingService $bookings,
        private readonly CancellationService $cancellations,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::CITIES as $name => [$latitude, $longitude]) {
            $this->cities[$name] = (new City())->setName($name)->setLatitude($latitude)->setLongitude($longitude);
            $manager->persist($this->cities[$name]);
        }

        $this->user($manager, 'admin', 'Admin', 'Demo', ['ROLE_ADMIN']);

        $karim = $this->user($manager, 'karim', 'Karim', 'Alaoui');
        $salma = $this->user($manager, 'salma', 'Salma', 'Bennani');
        $hicham = $this->user($manager, 'hicham', 'Hicham', 'Idrissi');

        $amina = $this->user($manager, 'amina', 'Amina', 'Tazi');
        $youssef = $this->user($manager, 'youssef', 'Youssef', 'Amrani');
        $fatima = $this->user($manager, 'fatima', 'Fatima', 'Ouazzani');
        $omar = $this->user($manager, 'omar', 'Omar', 'Chraibi');
        $nadia = $this->user($manager, 'nadia', 'Nadia', 'Fassi');

        $logan = $this->vehicle($manager, $karim, 'Dacia', 'Logan', 'Blanc', '12345-A-33');
        $clio = $this->vehicle($manager, $salma, 'Renault', 'Clio', 'Gris', '23456-B-1');
        $peugeot = $this->vehicle($manager, $hicham, 'Peugeot', '301', 'Noir', '34567-D-33');

        $manager->flush();

        $today = new \DateTimeImmutable('today');
        $day = static fn (int $offset, int $hour, int $minute = 0): \DateTimeImmutable => $today
            ->modify(sprintf('%+d days', $offset))
            ->setTime($hour, $minute);

        // Upcoming trips. Each route entry: city, minutes after departure, leg price in centimes.
        $north = $this->trip($manager, $karim, $logan, 3, $day(1, 8), [
            ['Agadir', 0, null], ['Marrakech', 180, 8000], ['Casablanca', 360, 9000],
        ]);
        $coast = $this->trip($manager, $salma, $clio, 4, $day(2, 7, 30), [
            ['Casablanca', 0, null], ['El Jadida', 90, 4000], ['Safi', 210, 6000], ['Essaouira', 330, 5000], ['Agadir', 510, 7000],
        ]);
        $evening = $this->trip($manager, $hicham, $peugeot, 4, $day(1, 17), [
            ['Agadir', 0, null], ['Taroudant', 80, 3000],
        ]);
        $full = $this->trip($manager, $karim, $logan, 3, $day(3, 9), [
            ['Marrakech', 0, null], ['Essaouira', 170, 7000],
        ]);
        $south = $this->trip($manager, $hicham, $peugeot, 3, $day(5, 7), [
            ['Tiznit', 0, null], ['Agadir', 90, 3500], ['Marrakech', 270, 8000],
        ]);
        $this->trip($manager, $salma, $clio, 3, $day(4, 18), [
            ['Casablanca', 0, null], ['Rabat', 75, 3500],
        ]);
        $cancelled = $this->trip($manager, $hicham, $peugeot, 4, $day(6, 10), [
            ['Agadir', 0, null], ['Essaouira', 160, 6000],
        ]);

        $this->book($amina, $north, 0, 1);
        $this->book($youssef, $north, 1, 2, 2);
        $this->book($fatima, $coast, 0, 2);
        $this->book($omar, $coast, 2, 4);
        $this->book($nadia, $evening, 0, 1);
        $this->book($fatima, $full, 0, 1, 3);

        $dropped = $this->book($youssef, $south, 0, 2);
        $this->cancellations->cancelByPassenger($dropped, $youssef);

        $this->book($nadia, $cancelled, 0, 1);
        $this->cancellations->cancelByDriver($cancelled, $hicham);

        // Past trips, completed and reviewed.
        $lastWeek = $this->trip($manager, $karim, $logan, 3, $day(-7, 8), [
            ['Agadir', 0, null], ['Marrakech', 180, 8000], ['Casablanca', 360, 9000],
        ]);
        $recent = $this->trip($manager, $salma, $clio, 3, $day(-3, 9), [
            ['Rabat', 0, null], ['Casablanca', 75, 3500],
        ]);

        $aminaPast = $this->book($amina, $lastWeek, 0, 2, 1, $day(-9, 12));
        $youssefPast = $this->book($youssef, $lastWeek, 0, 1, 1, $day(-9, 13));
        $omarPast = $this->book($omar, $recent, 0, 1, 1, $day(-5, 12));

        // Arrived yesterday but not confirmed yet: try "trajet effectué" on it.
        $yesterday = $this->trip($manager, $hicham, $peugeot, 3, $day(-1, 9), [
            ['Agadir', 0, null], ['Tiznit', 90, 3500],
        ]);
        $this->book($nadia, $yesterday, 0, 1, 1, $day(-2, 12));

        $lastWeek->complete(new \DateTimeImmutable());
        $recent->complete(new \DateTimeImmutable());

        $manager->persist(new Review($aminaPast, $amina, 5, 'Conducteur ponctuel et prudent.'));
        $manager->persist(new Review($aminaPast, $karim, 5, 'Passagère agréable.'));
        $manager->persist(new Review($youssefPast, $youssef, 4, 'Bon trajet, un petit retard au départ.'));
        $manager->persist(new Review($omarPast, $omar, 5, 'Très bonne conduite.'));
        $manager->persist(new Review($omarPast, $salma, 4, 'À l\'heure au point de rendez-vous.'));

        $manager->flush();
    }

    /** @param list<string> $roles */
    private function user(ObjectManager $manager, string $login, string $firstName, string $lastName, array $roles = []): User
    {
        $user = (new User())
            ->setEmail($login.'@covoiturage.test')
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));
        $manager->persist($user);

        return $user;
    }

    private function vehicle(ObjectManager $manager, User $owner, string $brand, string $model, string $color, string $plate): Vehicle
    {
        $vehicle = (new Vehicle())
            ->setOwner($owner)
            ->setBrand($brand)
            ->setModel($model)
            ->setColor($color)
            ->setPlateNumber($plate)
            ->setSeats(4);
        $manager->persist($vehicle);

        return $vehicle;
    }

    /** @param list<array{string, int, int|null}> $route */
    private function trip(ObjectManager $manager, User $driver, Vehicle $vehicle, int $seats, \DateTimeImmutable $departure, array $route): Trip
    {
        $trip = new Trip($driver, $vehicle, $seats);

        foreach ($route as [$city, $minutes, $price]) {
            $trip->addStop($this->cities[$city], $departure->modify(sprintf('+%d minutes', $minutes)), $price);
        }

        $manager->persist($trip);
        $manager->flush();

        return $trip;
    }

    private function book(User $passenger, Trip $trip, int $from, int $to, int $seats = 1, \DateTimeImmutable $now = new \DateTimeImmutable()): Booking
    {
        return $this->bookings->book($passenger, $trip->getStops()->get($from), $trip->getStops()->get($to), $seats, $now);
    }
}
