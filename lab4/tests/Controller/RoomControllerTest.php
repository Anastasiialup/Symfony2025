<?php

namespace App\Tests\Controller;

use App\Entity\Room;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RoomControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $manager;
    private EntityRepository $roomRepository;
    private string $path = '/room/';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->manager = static::getContainer()->get('doctrine')->getManager();
        $this->roomRepository = $this->manager->getRepository(Room::class);

        foreach ($this->roomRepository->findAll() as $object) {
            $this->manager->remove($object);
        }

        $this->manager->flush();
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $crawler = $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('Room index');

        // Use the $crawler to perform additional assertions e.g.
        // self::assertSame('Some text on the page', $crawler->filter('.p')->first()->text());
    }

    public function testNew(): void
    {
        $this->markTestIncomplete();
        $this->client->request('GET', sprintf('%snew', $this->path));

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Save', [
            'room[number]' => 'Testing',
            'room[floor]' => 'Testing',
            'room[capacity]' => 'Testing',
            'room[pricePerMonth]' => 'Testing',
            'room[status]' => 'Testing',
            'room[dormitory]' => 'Testing',
        ]);

        self::assertResponseRedirects($this->path);

        self::assertSame(1, $this->roomRepository->count([]));
    }

    public function testShow(): void
    {
        $this->markTestIncomplete();
        $fixture = new Room();
        $fixture->setNumber('My Title');
        $fixture->setFloor('My Title');
        $fixture->setCapacity('My Title');
        $fixture->setPricePerMonth('My Title');
        $fixture->setStatus('My Title');
        $fixture->setDormitory('My Title');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('Room');

        // Use assertions to check that the properties are properly displayed.
    }

    public function testEdit(): void
    {
        $this->markTestIncomplete();
        $fixture = new Room();
        $fixture->setNumber('Value');
        $fixture->setFloor('Value');
        $fixture->setCapacity('Value');
        $fixture->setPricePerMonth('Value');
        $fixture->setStatus('Value');
        $fixture->setDormitory('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $fixture->getId()));

        $this->client->submitForm('Update', [
            'room[number]' => 'Something New',
            'room[floor]' => 'Something New',
            'room[capacity]' => 'Something New',
            'room[pricePerMonth]' => 'Something New',
            'room[status]' => 'Something New',
            'room[dormitory]' => 'Something New',
        ]);

        self::assertResponseRedirects('/room/');

        $fixture = $this->roomRepository->findAll();

        self::assertSame('Something New', $fixture[0]->getNumber());
        self::assertSame('Something New', $fixture[0]->getFloor());
        self::assertSame('Something New', $fixture[0]->getCapacity());
        self::assertSame('Something New', $fixture[0]->getPricePerMonth());
        self::assertSame('Something New', $fixture[0]->getStatus());
        self::assertSame('Something New', $fixture[0]->getDormitory());
    }

    public function testRemove(): void
    {
        $this->markTestIncomplete();
        $fixture = new Room();
        $fixture->setNumber('Value');
        $fixture->setFloor('Value');
        $fixture->setCapacity('Value');
        $fixture->setPricePerMonth('Value');
        $fixture->setStatus('Value');
        $fixture->setDormitory('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/room/');
        self::assertSame(0, $this->roomRepository->count([]));
    }
}
