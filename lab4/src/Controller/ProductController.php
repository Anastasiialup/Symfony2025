<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
class ProductController extends AbstractController
{
    /**
     * Отримує список усіх продуктів.
     * Маршрут: /api/products
     */
    #[Route('/products', name: 'get_products_list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        // TODO: Тут має бути логіка отримання даних з бази, наприклад, через ProductRepository
        // Оскільки у нас немає репозиторію, ми повертаємо тестові (мокові) дані.

        $products = [
            ['id' => 1, 'name' => 'Ноутбук X1', 'price' => 1200.00],
            ['id' => 2, 'name' => 'Смартфон Z3', 'price' => 750.00],
            ['id' => 3, 'name' => 'Бездротові навушники', 'price' => 99.99],
        ];

        return $this->json([
            'message' => 'Список продуктів успішно отримано',
            'data' => $products,
        ]);
    }
}