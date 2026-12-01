<?php

namespace App\Tests\Functional;

use App\Entity\User;

class RegistrationTest extends DemoDataWebTestCase
{
    public function testAVisitorCanCreateAnAccountAndIsLoggedIn(): void
    {
        $this->register(['registration[email]' => 'sara@covoiturage.test']);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Bonjour Sara');

        $user = $this->user('sara');
        self::assertNotSame('a-long-password', $user->getPassword());
        self::assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testAnEmailCanOnlyBeUsedOnce(): void
    {
        $this->register(['registration[email]' => 'amina@covoiturage.test']);

        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $this->entityManager()->getRepository(User::class)->findBy(['email' => 'amina@covoiturage.test']));
    }

    public function testAShortPasswordIsRefused(): void
    {
        $this->register(['registration[email]' => 'sara@covoiturage.test', 'registration[plainPassword]' => 'short']);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->entityManager()->getRepository(User::class)->findOneBy(['email' => 'sara@covoiturage.test']));
    }

    /** @param array<string, string> $values */
    private function register(array $values): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', $values + [
            'registration[firstName]' => 'Sara',
            'registration[lastName]' => 'Mansouri',
            'registration[plainPassword]' => 'a-long-password',
        ]);
    }
}
