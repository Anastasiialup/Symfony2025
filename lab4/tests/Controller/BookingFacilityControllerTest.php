<?php

namespace App\Tests\Controller;

use App\Entity\BookingFacility;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BookingFacilityControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $manager;
    private EntityRepository $bookingFacilityRepository;
    private string $path = '/booking/facility/';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->manager = static::getContainer()->get('doctrine')->getManager();
        $this->bookingFacilityRepository = $this->manager->getRepository(BookingFacility::class);

        foreach ($this->bookingFacilityRepository->findAll() as $object) {
            $this->manager->remove($object);
        }

        $this->manager->flush();
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $crawler = $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('BookingFacility index');

        // Use the $crawler to perform additional assertions e.g.
        // self::assertSame('Some text on the page', $crawler->filter('.p')->first()->text());
    }

    public function testNew(): void
    {
        $this->markTestIncomplete();
        $this->client->request('GET', sprintf('%snew', $this->path));

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Save', [
            'booking_facility[quantity]' => 'Testing',
            'booking_facility[priceAtBooking]' => 'Testing',
            'booking_facility[booking]' => 'Testing',
            'booking_facility[facility]' => 'Testing',
        ]);

        self::assertResponseRedirects($this->path);

        self::assertSame(1, $this->bookingFacilityRepository->count([]));
    }

    public function testShow(): void
    {
        $this->markTestIncomplete();
        $fixture = new BookingFacility();
        $fixture->setQuantity('My Title');
        $fixture->setPriceAtBooking('My Title');
        $fixture->setBooking('My Title');
        $fixture->setFacility('My Title');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('BookingFacility');

        // Use assertions to check that the properties are properly displayed.
    }

    public function testEdit(): void
    {
        $this->markTestIncomplete();
        $fixture = new BookingFacility();
        $fixture->setQuantity('Value');
        $fixture->setPriceAtBooking('Value');
        $fixture->setBooking('Value');
        $fixture->setFacility('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $fixture->getId()));

        $this->client->submitForm('Update', [
            'booking_facility[quantity]' => 'Something New',
            'booking_facility[priceAtBooking]' => 'Something New',
            'booking_facility[booking]' => 'Something New',
            'booking_facility[facility]' => 'Something New',
        ]);

        self::assertResponseRedirects('/booking/facility/');

        $fixture = $this->bookingFacilityRepository->findAll();

        self::assertSame('Something New', $fixture[0]->getQuantity());
        self::assertSame('Something New', $fixture[0]->getPriceAtBooking());
        self::assertSame('Something New', $fixture[0]->getBooking());
        self::assertSame('Something New', $fixture[0]->getFacility());
    }

    public function testRemove(): void
    {
        $this->markTestIncomplete();
        $fixture = new BookingFacility();
        $fixture->setQuantity('Value');
        $fixture->setPriceAtBooking('Value');
        $fixture->setBooking('Value');
        $fixture->setFacility('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/booking/facility/');
        self::assertSame(0, $this->bookingFacilityRepository->count([]));
    }
}
