<?php

namespace App\Controller;

use App\Entity\Food;
use App\Repository\CategoryRepository;
use App\Repository\FoodRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Annotations as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/food', name: 'app_api_food_')]
class FoodController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $manager,
        private FoodRepository $repository,
        private CategoryRepository $categoryRepository,
    ) {
    }

    // Transforme un plat en tableau pour la réponse JSON
    private function foodToArray(Food $food): array
    {
        return [
            'id' => $food->getId(),
            'title' => $food->getTitle(),
            'description' => $food->getDescription(),
            'price' => $food->getPrice(),
            'category' => [
                'id' => $food->getCategory()->getId(),
                'title' => $food->getCategory()->getTitle(),
            ],
        ];
    }

    /** @OA\Get(
     * path="/api/food",
     * summary="Lister tous les plats de la carte",
     * @OA\Response(
     * response=200,
     * description="Liste des plats"
     * )
     * )
     */
    #[Route(name: 'list', methods: 'GET')]
    public function list(): JsonResponse
    {
        $foods = $this->repository->findBy([], ['id' => 'ASC']);

        return new JsonResponse(
            array_map(fn (Food $food) => $this->foodToArray($food), $foods),
            Response::HTTP_OK
        );
    }

    /** @OA\Post(
     * path="/api/food",
     * summary="Ajouter un plat",
     * @OA\RequestBody(
     * required=true,
     * description="Données du plat à créer",
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="title", type="string", example="Risotto"),
     * @OA\Property(property="description", type="string", example="Riz arborio, parmesan"),
     * @OA\Property(property="price", type="number", example=28),
     * @OA\Property(property="categoryId", type="integer", example=2)
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Plat créé avec succès"
     * )
     * )
     */
    #[Route(name: 'new', methods: 'POST')]
    public function new(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $category = is_array($data) ? $this->categoryRepository->find($data['categoryId'] ?? 0) : null;

        // On vérifie les données reçues
        if (!$category || empty($data['title']) || !isset($data['price'])) {
            return new JsonResponse(['message' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        $food = (new Food())
            ->setTitle($data['title'])
            ->setDescription($data['description'] ?? '')
            ->setPrice((float) $data['price'])
            ->setCategory($category)
            ->setCreatedAt(new DateTimeImmutable());

        $this->manager->persist($food);
        $this->manager->flush();

        return new JsonResponse($this->foodToArray($food), Response::HTTP_CREATED);
    }

    /** @OA\Put(
     * path="/api/food/{id}",
     * summary="Modifier un plat par ID",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID du plat à modifier",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Plat modifié avec succès"
     * ),
     * @OA\Response(
     * response=404,
     * description="Plat non trouvé"
     * )
     * )
     */
    #[Route('/{id}', name: 'edit', methods: 'PUT')]
    public function edit(int $id, Request $request): JsonResponse
    {
        $food = $this->repository->findOneBy(['id' => $id]);
        if (!$food) {
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['title']) || !isset($data['price'])) {
            return new JsonResponse(['message' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        $food->setTitle($data['title']);
        $food->setDescription($data['description'] ?? '');
        $food->setPrice((float) $data['price']);

        // La catégorie est modifiée seulement si elle est envoyée et qu'elle existe
        if (isset($data['categoryId'])) {
            $category = $this->categoryRepository->find($data['categoryId']);
            if ($category) {
                $food->setCategory($category);
            }
        }

        $food->setUpdatedAt(new DateTimeImmutable());
        $this->manager->flush();

        return new JsonResponse($this->foodToArray($food), Response::HTTP_OK);
    }

    /** @OA\Delete(
     * path="/api/food/{id}",
     * summary="Supprimer un plat par ID",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID du plat à supprimer",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=204,
     * description="Plat supprimé avec succès"
     * ),
     * @OA\Response(
     * response=404,
     * description="Plat non trouvé"
     * )
     * )
     */
    #[Route('/{id}', name: 'delete', methods: 'DELETE')]
    public function delete(int $id): JsonResponse
    {
        $food = $this->repository->findOneBy(['id' => $id]);
        if ($food) {
            $this->manager->remove($food);
            $this->manager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        return new JsonResponse(null, Response::HTTP_NOT_FOUND);
    }
}
