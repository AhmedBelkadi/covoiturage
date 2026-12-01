<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Base class for HTTP tests. Each test starts from the demo data, loaded with the
 * same command as on a real installation.
 */
abstract class DemoDataWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Safety net: never empty the development database.
        self::assertStringEndsWith('_test', (string) $this->entityManager()->getConnection()->getDatabase());

        $command = new CommandTester((new Application(static::$kernel))->find('doctrine:fixtures:load'));
        $command->execute([], ['interactive' => false]);
        $command->assertCommandIsSuccessful();

        $this->entityManager()->clear();
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    /**
     * @template T of object
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $criteria
     *
     * @return T
     */
    protected function findOne(string $class, array $criteria = []): object
    {
        $entity = $this->entityManager()->getRepository($class)->findOneBy($criteria);
        self::assertNotNull($entity, 'Missing demo data: '.$class);

        return $entity;
    }

    protected function user(string $login): User
    {
        return $this->findOne(User::class, ['email' => $login.'@covoiturage.test']);
    }
}
