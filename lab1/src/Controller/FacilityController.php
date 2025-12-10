<?php

namespace App\Controller;

use App\Entity\Facility;
use App\Service\FacilityService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/facilities')]
class FacilityController extends AbstractController
{
    public function __construct(
        private FacilityService $facilityService,
        private ValidatorService $validatorService
    ) {}

    #[Route('', name: 'facility_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $facilities = $this->facilityService->getAll();
        return $this->json($facilities, 200, [], ['groups' => 'facility:read']);
    }

    #[Route('/{id}', name: 'facility_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $facility = $this->facilityService->getById($id);

        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], 404);
        }
        return $this->json($facility, 200, [], ['groups' => 'facility:read']);
    }

    #[Route('', name: 'facility_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        try {
            $facility = new Facility();
            $facility->setName($data['name']);
            // ВИПРАВЛЕНО: Додано встановлення опису
            $facility->setDescription($data['description'] ?? null);
            $facility->setPrice((float)($data['price'] ?? 0.0));

            $newFacility = $this->facilityService->create($facility);

            return $this->json($newFacility, 201, [], ['groups' => 'facility:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Facility.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'facility_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], 400);
        }

        $facility = $this->facilityService->getById($id);
        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], 404);
        }

        try {
            $facility->setName($data['name'] ?? $facility->getName());
            // ВИПРАВЛЕНО: Додано встановлення опису
            // Використовуємо $data['description'] або поточне значення, якщо його немає у запиті
            $facility->setDescription($data['description'] ?? $facility->getDescription());
            $facility->setPrice(isset($data['price']) ? (float)$data['price'] : $facility->getPrice());

            $updatedFacility = $this->facilityService->update($facility);

            return $this->json($updatedFacility, 200, [], ['groups' => 'facility:read']);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Facility.', 'error' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'facility_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $facility = $this->facilityService->getById($id);

        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], 404);
        }

        try {
            $this->facilityService->delete($facility);
            return new JsonResponse(null, 204);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Facility.', 'error' => $e->getMessage()], 500);
        }
    }
}