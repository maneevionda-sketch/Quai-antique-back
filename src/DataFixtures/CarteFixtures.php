<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Food;
use App\Entity\Picture;
use App\Entity\Restaurant;
use App\Service\Utils;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class CarteFixtures extends Fixture implements FixtureGroupInterface
{
    // Groupe à part : on peut charger ces données sans toucher aux utilisateurs
    public static function getGroups(): array
    {
        return ['carte'];
    }

    public function load(ObjectManager $manager): void
    {
        // Catégories et plats de la carte : [titre, description, prix]
        $carte = [
            'Les Entrées' => [
                ['Prémices Automnales', 'Champignons en textures, ail des ours', 30],
                ['Pâté de campagne', 'Sorbet de cornichon, tuile de pain', 22],
            ],
            'Les Plats' => [
                ['Risotto aux champignons et parmesan', 'Riz arborio, champignons, parmesan', 28],
                ['Poisson de nos côtes', 'Oignon grillé, émulsion d\'oignon', 36],
                ['Viande du moment', 'Carottes, chou-fleur, jus de viande', 43],
            ],
            'Les Desserts' => [
                ['Chocolat', 'Crémeux et mousse chocolat noir', 14],
            ],
            'Les Vins' => [
                ['La Dame de Montrose', 'Saint-Estèphe', 32],
            ],
            'Les Boissons' => [
                ['Le jardin doré', 'Cocktail sans alcool, jus de mangue, citron vert', 24],
                ['Braise et Cendre', 'Cocktail signature, bourbon, sirop de romarin fumé', 27],
            ],
        ];

        foreach ($carte as $categoryTitle => $foods) {
            $category = (new Category())
                ->setTitle($categoryTitle)
                ->setCreatedAt(new DateTimeImmutable());
            $manager->persist($category);

            foreach ($foods as [$title, $description, $price]) {
                $food = (new Food())
                    ->setTitle($title)
                    ->setDescription($description)
                    ->setPrice($price)
                    ->setCategory($category)
                    ->setCreatedAt(new DateTimeImmutable());
                $manager->persist($food);
            }
        }

        // Photos de la galerie : [titre, nom du fichier dans le dossier images du front]
        $pictures = [
            ['Plat du restaurant', 'food.jpg'],
            ['Vins', 'vins.jpg'],
            ['Soupe aux légumes', 'soupe.jpg'],
            ['Chef', 'chef.jpg'],
            ['Clients', 'clients.jpg'],
            ['Saumon', 'saumon.jpg'],
        ];

        // Les photos sont rattachées au restaurant déjà en base
        $restaurant = $manager->getRepository(Restaurant::class)->findOneBy([]);
        if ($restaurant) {
            foreach ($pictures as [$title, $imagePath]) {
                $picture = (new Picture())
                    ->setTitle($title)
                    ->setSlug(Utils::slugify($title))
                    ->setImagePath($imagePath)
                    ->setRestaurant($restaurant)
                    ->setCreatedAt(new DateTimeImmutable());
                $manager->persist($picture);
            }
        }

        $manager->flush();
    }
}