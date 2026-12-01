<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class DatabaseStateCommandTest extends DatabaseTestCase
{
    public function testADatabaseWithAnAccountIsNeverReportedEmpty(): void
    {
        $command = new CommandTester((new Application(self::$kernel))->find('app:database:state'));

        $command->execute([]);
        self::assertSame('empty', trim($command->getDisplay()));

        $this->createUser('someone');

        $command->execute([]);
        self::assertSame('filled', trim($command->getDisplay()));
    }
}
