<?php

namespace App\Tests\Controller;

use App\Entity\Staff;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StaffControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $manager;
    private EntityRepository $staffRepository;
    private string $path = '/staff/';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->manager = static::getContainer()->get('doctrine')->getManager();
        $this->staffRepository = $this->manager->getRepository(Staff::class);

        foreach ($this->staffRepository->findAll() as $object) {
            $this->manager->remove($object);
        }

        $this->manager->flush();
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $crawler = $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('Staff index');

        // Use the $crawler to perform additional assertions e.g.
        // self::assertSame('Some text on the page', $crawler->filter('.p')->first()->text());
    }

    public function testNew(): void
    {
        $this->markTestIncomplete();
        $this->client->request('GET', sprintf('%snew', $this->path));

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Save', [
            'staff[firstName]' => 'Testing',
            'staff[lastName]' => 'Testing',
            'staff[role]' => 'Testing',
            'staff[email]' => 'Testing',
            'staff[phone]' => 'Testing',
            'staff[dormitory]' => 'Testing',
        ]);

        self::assertResponseRedirects($this->path);

        self::assertSame(1, $this->staffRepository->count([]));
    }

    public function testShow(): void
    {
        $this->markTestIncomplete();
        $fixture = new Staff();
        $fixture->setFirstName('My Title');
        $fixture->setLastName('My Title');
        $fixture->setRole('My Title');
        $fixture->setEmail('My Title');
        $fixture->setPhone('My Title');
        $fixture->setDormitory('My Title');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('Staff');

        // Use assertions to check that the properties are properly displayed.
    }

    public function testEdit(): void
    {
        $this->markTestIncomplete();
        $fixture = new Staff();
        $fixture->setFirstName('Value');
        $fixture->setLastName('Value');
        $fixture->setRole('Value');
        $fixture->setEmail('Value');
        $fixture->setPhone('Value');
        $fixture->setDormitory('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $fixture->getId()));

        $this->client->submitForm('Update', [
            'staff[firstName]' => 'Something New',
            'staff[lastName]' => 'Something New',
            'staff[role]' => 'Something New',
            'staff[email]' => 'Something New',
            'staff[phone]' => 'Something New',
            'staff[dormitory]' => 'Something New',
        ]);

        self::assertResponseRedirects('/staff/');

        $fixture = $this->staffRepository->findAll();

        self::assertSame('Something New', $fixture[0]->getFirstName());
        self::assertSame('Something New', $fixture[0]->getLastName());
        self::assertSame('Something New', $fixture[0]->getRole());
        self::assertSame('Something New', $fixture[0]->getEmail());
        self::assertSame('Something New', $fixture[0]->getPhone());
        self::assertSame('Something New', $fixture[0]->getDormitory());
    }

    public function testRemove(): void
    {
        $this->markTestIncomplete();
        $fixture = new Staff();
        $fixture->setFirstName('Value');
        $fixture->setLastName('Value');
        $fixture->setRole('Value');
        $fixture->setEmail('Value');
        $fixture->setPhone('Value');
        $fixture->setDormitory('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/staff/');
        self::assertSame(0, $this->staffRepository->count([]));
    }
}
