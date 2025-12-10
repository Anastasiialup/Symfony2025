<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class Lab1Controller extends AbstractController
{
    private $items = [];

    /**
     * @Route("/lab1", name="lab1_index")
     */
    public function index(): Response
    {
        return $this->json($this->items); // READ
    }

    /**
     * @Route("/lab1/create/{item}", name="lab1_create")
     */
    public function create($item): Response
    {
        $this->items[] = $item; // CREATE
        return $this->json($this->items);
    }

    /**
     * @Route("/lab1/update/{index}/{item}", name="lab1_update")
     */
    public function update($index, $item): Response
    {
        if (isset($this->items[$index])) {
            $this->items[$index] = $item; // UPDATE
        }
        return $this->json($this->items);
    }

    /**
     * @Route("/lab1/delete/{index}", name="lab1_delete")
     */
    public function delete($index): Response
    {
        if (isset($this->items[$index])) {
            unset($this->items[$index]); // DELETE
            $this->items = array_values($this->items); // перевпорядкування
        }
        return $this->json($this->items);
    }
}
