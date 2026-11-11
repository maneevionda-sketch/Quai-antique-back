<?php

namespace App\Controller;

use App\Entity\Picture;
use App\Repository\PictureRepository;
use App\Repository\RestaurantRepository;
use App\Service\Utils;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Annotations as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/picture', name: 'app_api_picture_')]
class PictureController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $manager,
        private PictureRepository $repository,
        private RestaurantRepository $restaurantRepository,
    ) {
    }

    // Transforme une photo en tableau pour la réponse JSON
    private function pictureToArray(Picture $picture): array
    {
        return [
            'id' => $picture->getId(),
            'title' => $picture->getTitle(),
            'slug' => $picture->getSlug(),
            'imagePath' => $picture->getImagePath(),
        ];
    }

    /** @OA\Get(
     * path="/api/picture",
     * summary="Lister les photos de la galerie",
     * @OA\Response(
     * response=200,
     * description="Liste des photos"
     * )
     * )
     */
    #[Route(name: 'list', methods: 'GET')]
    public function list(): JsonResponse
    {
        $pictures = $this->repository->findBy([], ['id' => 'ASC']);

        return new JsonResponse(
            array_map(fn (Picture $picture) => $this->pictureToArray($picture), $pictures),
            Response::HTTP_OK
        );
    }

    /** @OA\Post(
     * path="/api/picture",
     * summary="Ajouter une photo",
     * @OA\RequestBody(
     * required=true,
     * description="Données de la photo à créer",
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="title", type="string", example="Saumon"),
     * @OA\Property(property="imagePath", type="string", example="saumon.jpg")
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Photo créée avec succès"
     * )
     * )
     */
    #[Route(name: 'new', methods: 'POST')]
    public function new(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['title']) || empty($data['imagePath'])) {
            return new JsonResponse(['message' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        // Il n'y a qu'un seul restaurant : on y rattache la photo
        $restaurant = $this->restaurantRepository->findOneBy([]);
        if (!$restaurant) {
            return new JsonResponse(['message' => 'Aucun restaurant en base'], Response::HTTP_BAD_REQUEST);
        }

        $picture = (new Picture())
            ->setTitle($data['title'])
            ->setSlug(Utils::slugify($data['title']))
            ->setImagePath($data['imagePath'])
            ->setRestaurant($restaurant)
            ->setCreatedAt(new DateTimeImmutable());

        $this->manager->persist($picture);
        $this->manager->flush();

        return new JsonResponse($this->pictureToArray($picture), Response::HTTP_CREATED);
    }

    /** @OA\Put(
     * path="/api/picture/{id}",
     * summary="Modifier une photo par ID",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID de la photo à modifier",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Photo modifiée avec succès"
     * ),
     * @OA\Response(
     * response=404,
     * description="Photo non trouvée"
     * )
     * )
     */
    #[Route('/{id}', name: 'edit', methods: 'PUT')]
    public function edit(int $id, Request $request): JsonResponse
    {
        $picture = $this->repository->findOneBy(['id' => $id]);
        if (!$picture) {
            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['title'])) {
            return new JsonResponse(['message' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        $picture->setTitle($data['title']);
        $picture->setSlug(Utils::slugify($data['title']));

        // L'image est modifiée seulement si une nouvelle est envoyée
        if (!empty($data['imagePath'])) {
            $picture->setImagePath($data['imagePath']);
        }

        $picture->setUpdatedAt(new DateTimeImmutable());
        $this->manager->flush();

        return new JsonResponse($this->pictureToArray($picture), Response::HTTP_OK);
    }

    /** @OA\Delete(
     * path="/api/picture/{id}",
     * summary="Supprimer une photo par ID",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID de la photo à supprimer",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=204,
     * description="Photo supprimée avec succès"
     * ),
     * @OA\Response(
     * response=404,
     * description="Photo non trouvée"
     * )
     * )
     */
    #[Route('/{id}', name: 'delete', methods: 'DELETE')]
    public function delete(int $id): JsonResponse
    {
        $picture = $this->repository->findOneBy(['id' => $id]);
        if ($picture) {
            $this->manager->remove($picture);
            $this->manager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        return new JsonResponse(null, Response::HTTP_NOT_FOUND);
    }
}
