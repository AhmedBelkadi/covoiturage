<?php

namespace App\Publishing;

use App\Entity\Vehicle;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * What a driver types to publish a trip. The rules about the route itself
 * (order of the times, unique cities, number of seats) stay in the Trip entity.
 */
final class TripDraft
{
    private const INTERMEDIATE_STOPS = 3;

    #[Assert\NotNull(message: 'Choisissez un véhicule.')]
    public ?Vehicle $vehicle = null;

    #[Assert\NotNull(message: 'Indiquez le nombre de places.')]
    #[Assert\Range(min: 1, max: 8)]
    public ?int $seats = null;

    #[Assert\Valid]
    public StopDraft $departure;

    /** @var list<StopDraft> optional stops, empty lines are ignored */
    #[Assert\Valid]
    public array $via = [];

    #[Assert\Valid]
    public StopDraft $arrival;

    public function __construct()
    {
        $this->departure = new StopDraft();
        $this->arrival = new StopDraft();

        for ($i = 0; $i < self::INTERMEDIATE_STOPS; ++$i) {
            $this->via[] = new StopDraft();
        }
    }

    /** @return list<StopDraft> departure, the intermediate stops filled in, arrival */
    public function route(): array
    {
        $via = array_filter($this->via, static fn (StopDraft $stop): bool => !$stop->isEmpty());

        return [$this->departure, ...array_values($via), $this->arrival];
    }

    #[Assert\Callback]
    public function validateStops(ExecutionContextInterface $context): void
    {
        $this->requireComplete($context, 'departure', $this->departure, false);

        foreach ($this->via as $index => $stop) {
            if (!$stop->isEmpty()) {
                $this->requireComplete($context, 'via['.$index.']', $stop, true);
            }
        }

        $this->requireComplete($context, 'arrival', $this->arrival, true);
    }

    private function requireComplete(ExecutionContextInterface $context, string $path, StopDraft $stop, bool $withPrice): void
    {
        if (null === $stop->city) {
            $context->buildViolation('Choisissez une ville.')->atPath($path.'.city')->addViolation();
        }

        if (null === $stop->scheduledAt) {
            $context->buildViolation('Indiquez la date et l\'heure.')->atPath($path.'.scheduledAt')->addViolation();
        }

        if ($withPrice && null === $stop->price) {
            $context->buildViolation('Indiquez le prix.')->atPath($path.'.price')->addViolation();
        }
    }
}
