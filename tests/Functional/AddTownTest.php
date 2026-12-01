<?php

namespace App\Tests\Functional;

use App\Entity\City;

class AddTownTest extends DemoDataWebTestCase
{
    public function testADriverAddsAMissingTown(): void
    {
        $this->add('Ouarzazate');

        self::assertResponseRedirects('/conducteur/villes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'Ville ajoutée : Ouarzazate');

        $this->entityManager()->clear();
        self::assertSame(30.9189, $this->findOne(City::class, ['name' => 'Ouarzazate'])->getLatitude());
    }

    public function testAListedTownIsNotAddedTwice(): void
    {
        $this->add('agadir');

        self::assertResponseRedirects('/conducteur/villes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'déjà dans la liste');
        self::assertSame(1, $this->entityManager()->getRepository(City::class)->count(['name' => 'Agadir']));
    }

    public function testAnUnknownTownIsReported(): void
    {
        $this->add('Nullepart');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Aucune ville marocaine');
    }

    public function testAnAddressIsNotSent(): void
    {
        $this->add('12 rue des Fleurs');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'seulement le nom');
    }

    private function add(string $name): void
    {
        $this->client->loginUser($this->user('karim'));
        $this->client->request('GET', '/conducteur/villes');
        $this->client->submitForm('Chercher et ajouter', ['form[name]' => $name]);
    }
}
