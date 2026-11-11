<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use OpenApi\Annotations as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/category', name: 'app_api_category_')]
class CategoryController extends AbstractController
{
    public function __construct(private CategoryRepository $repository)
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
}
