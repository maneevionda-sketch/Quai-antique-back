<?php

namespace App\Controller;

use App\Repository\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/horaires', name: 'app_api_horaires_')]
class HorairesController extends AbstractController
{
    public function __construct(private RestaurantRepository $repository, private EntityManagerInterface $manager)
    {
    }

    #[Route(name: 'show', methods: 'GET')]
    public function show(): JsonResponse
    {
        $restaurant = $this->repository->findOneBy([]);

        return $this->json([
            'midi' => $restaurant?->getAmOpeningTime()[0] ?? '12:00',
            'soir' => $restaurant?->getPmOpeningTime()[0] ?? '19:00',
            'maxGuest' => $restaurant?->getMaxGuest() ?? 0,
        ]);
    }

    #[Route(name: 'edit', methods: 'PUT')]
    public function edit(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $midi = (string) ($data['midi'] ?? '');
        $soir = (string) ($data['soir'] ?? '');
        $max = (int) ($data['maxGuest'] ?? 0);
        $format = '/^([01]\d|2[0-3]):(00|15|30|45)$/';
        if (!preg_match($format, $midi) || !preg_match($format, $soir)
            || $midi < '10:00' || $midi > '14:00' || $soir < '17:00' || $soir > '22:00' || $max < 1) {
            return $this->json(['message' => 'Midi entre 10h et 14h, soir entre 17h et 22h, par quart d\'heure'], 400);
        }
        $restaurant = $this->repository->findOneBy([]);
        if (!$restaurant) {
            return $this->json(['message' => 'Aucun restaurant en base'], 404);
        }
        // Chaque service dure deux heures
        $service = fn (string $debut) => [$debut, date('H:i', strtotime($debut.' +2 hours'))];
        $restaurant->setAmOpeningTime($service($midi))->setPmOpeningTime($service($soir))->setMaxGuest($max);
        $this->manager->flush();

        return $this->show();
    }
}
