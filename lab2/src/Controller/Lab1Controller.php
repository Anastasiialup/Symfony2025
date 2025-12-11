<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request; // Потрібен для POST/PUT
use Symfony\Component\Routing\Annotation\Route;

class Lab1Controller extends AbstractController
{
    // Ваш масив для імітації "бази даних"
    private $items = [];

    /**
     * READ (Отримати всі)
     * @Route("/lab1", name="lab1_index", methods: ["GET"])
     */
    public function index(): Response
    {
        return $this->json($this->items);
    }

    /**
     * CREATE (Створити)
     * Використовує POST та читає дані з тіла запиту
     * @Route("/lab1", name="lab1_create", methods: ["POST"])
     */
    public function create(Request $request): Response
    {
        // 1. Отримуємо JSON-вміст з тіла запиту
        $data = json_decode($request->getContent(), true);

        // Перевірка, чи дані не пусті (наприклад, очікуємо "item")
        if (isset($data['item'])) {
            $this->items[] = $data['item'];
            return $this->json($this->items, Response::HTTP_CREATED); // 201 Created
        }

        return $this->json(['error' => 'Missing "item" parameter in JSON body.'], Response::HTTP_BAD_REQUEST);
    }

    /**
     * UPDATE (Оновити)
     * Використовує PUT, читає дані з тіла запиту та URL-параметр для індексу
     * @Route("/lab1/{index}", name="lab1_update", methods: ["PUT"])
     */
    public function update(Request $request, int $index): Response
    {
        // 1. Отримуємо JSON-вміст з тіла запиту
        $data = json_decode($request->getContent(), true);

        if (!isset($this->items[$index])) {
            return $this->json(['error' => 'Item not found.'], Response::HTTP_NOT_FOUND); // 404 Not Found
        }

        // Перевірка, чи дані не пусті (наприклад, очікуємо "item")
        if (isset($data['item'])) {
            $this->items[$index] = $data['item'];
            return $this->json($this->items);
        }

        return $this->json(['error' => 'Missing "item" parameter in JSON body.'], Response::HTTP_BAD_REQUEST);
    }

    /**
     * DELETE (Видалити)
     * Використовує DELETE та URL-параметр для індексу
     * @Route("/lab1/{index}", name="lab1_delete", methods: ["DELETE"])
     */
    public function delete(int $index): Response
    {
        if (isset($this->items[$index])) {
            unset($this->items[$index]);
            $this->items = array_values($this->items); // перевпорядкування
            return new Response(null, Response::HTTP_NO_CONTENT); // 204 No Content
        }

        return $this->json(['error' => 'Item not found.'], Response::HTTP_NOT_FOUND); // 404 Not Found
    }
}
