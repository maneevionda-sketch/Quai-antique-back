<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Repository\FoodRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use OpenApi\Annotations as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/category', name: 'app_api_category_')]
class CategoryController extends AbstractController
{
    public function __construct(private CategoryRepository $repository, private EntityManagerInterface $manager)
    {
    }

    /** @OA\Get(
     * path="/api/category",
     * summary="Lister les catégories de la carte",
     * @OA\Response(
     * response=200,
     * description="Liste des catégories"
     * )
     * )
     */
    #[Route(name: 'list', methods: 'GET')]
    public function list(): JsonResponse
    {
        $categories = $this->repository->findBy([], ['id' => 'ASC']);

        $responseData = array_map(fn (Category $category) => [
            'id' => $category->getId(),
            'title' => $category->getTitle(),
        ], $categories);

        return new JsonResponse($responseData, Response::HTTP_OK);
    }

    #[Route(name: 'new', methods: 'POST')]
    public function new(Request $request): JsonResponse
    {
        return $this->enregistrer((new Category())->setCreatedAt(new \DateTimeImmutable()), $request);
    }

    #[Route('/{id}', name: 'edit', methods: 'PUT')]
    public function edit(Category $category, Request $request): JsonResponse
    {
        return $this->enregistrer($category, $request);
    }

    // Suppression refusée si des plats utilisent la catégorie
    #[Route('/{id}', name: 'delete', methods: 'DELETE')]
    public function delete(Category $category, FoodRepository $foods): JsonResponse
    {
        if ($foods->count(['category' => $category]) > 0) {
            return new JsonResponse(['message' => 'Catégorie utilisée par des plats'], Response::HTTP_CONFLICT);
        }
        $this->manager->remove($category);
        $this->manager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function enregistrer(Category $category, Request $request): JsonResponse
    {
        $title = trim((string) (json_decode($request->getContent(), true)['title'] ?? ''));
        if ($title === '') {
            return new JsonResponse(['message' => 'Titre obligatoire'], Response::HTTP_BAD_REQUEST);
        }
        $category->setTitle($title);
        $this->manager->persist($category);
        $this->manager->flush();

        return new JsonResponse(['id' => $category->getId(), 'title' => $title], Response::HTTP_OK);
    }
}
