<?php

namespace App\Controller;

use App\Service\FacilityService;
use App\Service\ValidatorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use InvalidArgumentException;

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
        return $this->json($facilities, Response::HTTP_OK, [], ['groups' => 'facility:read']);
    }

    #[Route('/{id}', name: 'facility_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $facility = $this->facilityService->getById($id);

        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($facility, Response::HTTP_OK, [], ['groups' => 'facility:read']);
    }

    #[Route('', name: 'facility_new', methods: ['POST'])]
    public function new(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $errors = $this->validatorService->validateFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Бізнес-логіка переміщена до сервісу
            $newFacility = $this->facilityService->createFromRequestData($data);

            return $this->json($newFacility, Response::HTTP_CREATED, [], ['groups' => 'facility:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not create Facility.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'facility_edit', methods: ['PUT'])]
    public function edit(int $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        // Припускаємо, що валідатор може бути використаний для PUT
        $errors = $this->validatorService->validateFacility($data);

        if (!empty($errors)) {
            return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $facility = $this->facilityService->getById($id);
        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            // Бізнес-логіка оновлення переміщена до сервісу
            $updatedFacility = $this->facilityService->updateFromRequestData($facility, $data);

            return $this->json($updatedFacility, Response::HTTP_OK, [], ['groups' => 'facility:read']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not update Facility.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'facility_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $facility = $this->facilityService->getById($id);

        if (!$facility) {
            return $this->json(['message' => 'Facility not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->facilityService->delete($facility);
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        } catch (Throwable $e) {
            return $this->json(['message' => 'Could not delete Facility.', 'error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}