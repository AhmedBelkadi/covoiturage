<?php

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;

class LoginTest extends DemoDataWebTestCase
{
    public function testADemoAccountCanLogIn(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', [
            '_username' => 'amina@covoiturage.test',
            '_password' => AppFixtures::PASSWORD,
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Bonjour Amina');
    }

    public function testAWrongPasswordIsRefused(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', [
            '_username' => 'amina@covoiturage.test',
            '_password' => 'wrong-password',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorExists('.alert');
        self::assertSelectorExists('input[name="_password"]');
    }
}
