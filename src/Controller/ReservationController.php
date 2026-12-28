<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Repository\RestaurantRepository;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Annotations as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/reservation', name: 'app_api_reservation_')]
class ReservationController extends AbstractController
{
    private const ROUTE_ID = '/{id}';
    private const MSG_NON_CONNECTE = 'Non connecté';

    public function __construct(
        private EntityManagerInterface $manager,
        private ReservationRepository $repository,
        private RestaurantRepository $restaurantRepository,
    ) {
    }

    /** @OA\Post(
     * path="/api/reservation",
     * summary="Créer une réservation",
     * @OA\RequestBody(
     * required=true,
     * description="Données de la réservation",
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="date", type="string", example="2026-12-24"),
     * @OA\Property(property="heure", type="string", example="19:30"),
     * @OA\Property(property="nbPersonnes", type="integer", example=4),
     * @OA\Property(property="allergie", type="string", example="Arachides")
     * )
     * ),
     * @OA\Response(response=201, description="Réservation créée avec succès"),
     * @OA\Response(response=400, description="Données invalides"),
     * @OA\Response(response=401, description="Non connecté")
     * )
     */
    #[Route(methods: 'POST')]
    public function new(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['message' => self::MSG_NON_CONNECTE], Response::HTTP_UNAUTHORIZED);
        }

        $data = json_decode($request->getContent(), true);

        // Le "!" remet les autres champs à zéro (date à minuit, heure sans date)
        $date = DateTime::createFromFormat('!Y-m-d', $data['date'] ?? '');
        $heure = DateTime::createFromFormat('!H:i', $data['heure'] ?? '');
        $nbPersonnes = (int) ($data['nbPersonnes'] ?? 0);
        $allergie = trim($data['allergie'] ?? '');

        if (!$date || !$heure || $date < new DateTime('today')
            || $nbPersonnes < 1 || $nbPersonnes > 20 || mb_strlen($allergie) > 255) {
            return new JsonResponse(['message' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        // Lundi fermé, créneaux de 15 min, arrivée possible la 1re heure du service
        if ($date->format('N') === '1' || !$this->creneauValide($heure)) {
            return new JsonResponse(['message' => 'Restaurant fermé à ce moment'], Response::HTTP_BAD_REQUEST);
        }
        if ($nbPersonnes > $this->placesRestantes($date, $heure)) {
            return new JsonResponse(['message' => 'Service complet'], Response::HTTP_CONFLICT);
        }

        $reservation = new Reservation();
        $reservation->setDate($date);
        $reservation->setHeure($heure);
        $reservation->setNbPersonnes($nbPersonnes);
        $reservation->setAllergie($allergie !== '' ? $allergie : null);
        $reservation->setClient($user);

        $this->manager->persist($reservation);
        $this->manager->flush();

        return new JsonResponse($this->toArray($reservation), Response::HTTP_CREATED);
    }

    /** @OA\Get(
     * path="/api/reservation",
     * summary="Lister les réservations de l'utilisateur connecté",
     * @OA\Response(response=200, description="Liste des réservations"),
     * @OA\Response(response=401, description="Non connecté")
     * )
     */
    #[Route(methods: 'GET')]
    public function list(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['message' => self::MSG_NON_CONNECTE], Response::HTTP_UNAUTHORIZED);
        }

        $reservations = $this->repository->findBy(
            ['client' => $user],
            ['date' => 'ASC', 'heure' => 'ASC']
        );

        return new JsonResponse(array_map(fn (Reservation $r) => $this->toArray($r), $reservations));
    }

    /** @OA\Delete(
     * path="/api/reservation/{id}",
     * summary="Annuler une réservation par ID",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID de la réservation à annuler",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(response=204, description="Réservation annulée avec succès"),
     * @OA\Response(response=401, description="Non connecté"),
     * @OA\Response(response=404, description="Réservation non trouvée")
     * )
     */
    #[Route(self::ROUTE_ID, name: 'delete', methods: 'DELETE')]
    public function delete(int $id): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['message' => self::MSG_NON_CONNECTE], Response::HTTP_UNAUTHORIZED);
        }

        // On ne peut annuler que ses propres réservations
        $reservation = $this->repository->findOneBy(['id' => $id, 'client' => $user]);
        if ($reservation) {
            $this->manager->remove($reservation);
            $this->manager->flush();

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        return new JsonResponse(null, Response::HTTP_NOT_FOUND);
    }

    #[Route('/disponibilite', name: 'disponibilite', methods: 'GET')]
    public function disponibilite(Request $request): JsonResponse
    {
        $date = DateTime::createFromFormat('!Y-m-d', (string) $request->query->get('date'));
        $heure = DateTime::createFromFormat('!H:i', (string) $request->query->get('heure'));
        if (!$date || !$heure) {
            return new JsonResponse(['message' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }
        $ouvert = $date->format('N') !== '1' && $this->creneauValide($heure);

        return new JsonResponse(['places' => $ouvert ? $this->placesRestantes($date, $heure) : 0]);
    }

    // Services de deux heures, dernière arrivée une heure après l'ouverture
    private function creneauValide(DateTime $heure): bool
    {
        if ((int) $heure->format('i') % 15 !== 0) {
            return false;
        }
        $restaurant = $this->restaurantRepository->findOneBy([]);
        $debuts = [
            $restaurant?->getAmOpeningTime()[0] ?? '12:00',
            $restaurant?->getPmOpeningTime()[0] ?? '19:00',
        ];
        $h = $heure->format('H:i');
        foreach ($debuts as $debut) {
            if ($h >= $debut && $h <= date('H:i', strtotime($debut.' +1 hour'))) {
                return true;
            }
        }

        return false;
    }

    // Capacité moins les convives déjà réservés sur le même service
    private function placesRestantes(DateTime $date, DateTime $heure): int
    {
        $places = $this->restaurantRepository->findOneBy([])?->getMaxGuest() ?? 0;
        $midi = $heure->format('H') < '16';
        foreach ($this->repository->findBy(['date' => $date]) as $resa) {
            if (($resa->getHeure()->format('H') < '16') === $midi) {
                $places -= $resa->getNbPersonnes();
            }
        }

        return max(0, $places);
    }

    // Transforme une réservation en tableau (sans exposer le client)
    private function toArray(Reservation $reservation): array
    {
        return [
            'id' => $reservation->getId(),
            'date' => $reservation->getDate()->format('Y-m-d'),
            'heure' => $reservation->getHeure()->format('H:i'),
            'nbPersonnes' => $reservation->getNbPersonnes(),
            'allergie' => $reservation->getAllergie(),
        ];
    }
}