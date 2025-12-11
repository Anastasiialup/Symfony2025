<?php

namespace App\Tests\Controller;

use App\Entity\MaintenanceRequest;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MaintenanceRequestControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $manager;
    private EntityRepository $maintenanceRequestRepository;
    private string $path = '/maintenance/request/';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->manager = static::getContainer()->get('doctrine')->getManager();
        $this->maintenanceRequestRepository = $this->manager->getRepository(MaintenanceRequest::class);

        foreach ($this->maintenanceRequestRepository->findAll() as $object) {
            $this->manager->remove($object);
        }

        $this->manager->flush();
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $crawler = $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('MaintenanceRequest index');

        // Use the $crawler to perform additional assertions e.g.
        // self::assertSame('Some text on the page', $crawler->filter('.p')->first()->text());
    }

    public function testNew(): void
    {
        $this->markTestIncomplete();
        $this->client->request('GET', sprintf('%snew', $this->path));

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Save', [
            'maintenance_request[description]' => 'Testing',
            'maintenance_request[status]' => 'Testing',
            'maintenance_request[createdAt]' => 'Testing',
            'maintenance_request[resolvedAt]' => 'Testing',
            'maintenance_request[room]' => 'Testing',
            'maintenance_request[student]' => 'Testing',
            'maintenance_request[staffAssigned]' => 'Testing',
        ]);

        self::assertResponseRedirects($this->path);

        self::assertSame(1, $this->maintenanceRequestRepository->count([]));
    }

    public function testShow(): void
    {
        $this->markTestIncomplete();
        $fixture = new MaintenanceRequest();
        $fixture->setDescription('My Title');
        $fixture->setStatus('My Title');
        $fixture->setCreatedAt('My Title');
        $fixture->setResolvedAt('My Title');
        $fixture->setRoom('My Title');
        $fixture->setStudent('My Title');
        $fixture->setStaffAssigned('My Title');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('MaintenanceRequest');

        // Use assertions to check that the properties are properly displayed.
    }

    public function testEdit(): void
    {
        $this->markTestIncomplete();
        $fixture = new MaintenanceRequest();
        $fixture->setDescription('Value');
        $fixture->setStatus('Value');
        $fixture->setCreatedAt('Value');
        $fixture->setResolvedAt('Value');
        $fixture->setRoom('Value');
        $fixture->setStudent('Value');
        $fixture->setStaffAssigned('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $fixture->getId()));

        $this->client->submitForm('Update', [
            'maintenance_request[description]' => 'Something New',
            'maintenance_request[status]' => 'Something New',
            'maintenance_request[createdAt]' => 'Something New',
            'maintenance_request[resolvedAt]' => 'Something New',
            'maintenance_request[room]' => 'Something New',
            'maintenance_request[student]' => 'Something New',
            'maintenance_request[staffAssigned]' => 'Something New',
        ]);

        self::assertResponseRedirects('/maintenance/request/');

        $fixture = $this->maintenanceRequestRepository->findAll();

        self::assertSame('Something New', $fixture[0]->getDescription());
        self::assertSame('Something New', $fixture[0]->getStatus());
        self::assertSame('Something New', $fixture[0]->getCreatedAt());
        self::assertSame('Something New', $fixture[0]->getResolvedAt());
        self::assertSame('Something New', $fixture[0]->getRoom());
        self::assertSame('Something New', $fixture[0]->getStudent());
        self::assertSame('Something New', $fixture[0]->getStaffAssigned());
    }

    public function testRemove(): void
    {
        $this->markTestIncomplete();
        $fixture = new MaintenanceRequest();
        $fixture->setDescription('Value');
        $fixture->setStatus('Value');
        $fixture->setCreatedAt('Value');
        $fixture->setResolvedAt('Value');
        $fixture->setRoom('Value');
        $fixture->setStudent('Value');
        $fixture->setStaffAssigned('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/maintenance/request/');
        self::assertSame(0, $this->maintenanceRequestRepository->count([]));
    }
}
