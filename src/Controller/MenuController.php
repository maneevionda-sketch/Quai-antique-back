<?php

namespace App\Controller;

use App\Entity\Menu;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/menu', name: 'app_api_menu_')]
class MenuController extends AbstractController
{
    public function __construct(private EntityManagerInterface $manager)
    {
    }

    #[Route(name: 'list', methods: 'GET')]
    public function list(): JsonResponse
    {
        return $this->json($this->manager->getRepository(Menu::class)->findBy([], ['id' => 'ASC']));
    }

    #[Route(name: 'new', methods: 'POST')]
    public function new(Request $request): JsonResponse
    {
        return $this->enregistrer(new Menu(), $request);
    }

    #[Route('/{id}', name: 'edit', methods: 'PUT')]
    public function edit(Menu $menu, Request $request): JsonResponse
    {
        return $this->enregistrer($menu, $request);
    }

    #[Route('/{id}', name: 'delete', methods: 'DELETE')]
    public function delete(Menu $menu): JsonResponse
    {
        $this->manager->remove($menu);
        $this->manager->flush();

        return $this->json(null, 204);
    }

    private function enregistrer(Menu $menu, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $menu->title = trim((string) ($data['title'] ?? ''));
        $menu->description = trim((string) ($data['description'] ?? ''));
        $menu->price = (int) ($data['price'] ?? 0);
        if ($menu->title === '' || $menu->description === '' || $menu->price <= 0) {
            return $this->json(['message' => 'Titre, description et prix obligatoires'], 400);
        }
        $this->manager->persist($menu);
        $this->manager->flush();

        return $this->json($menu);
    }
}
