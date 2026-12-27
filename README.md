# Quai Antique : API (Symfony)

## Prérequis
PHP 8.1 ou plus, Composer, MySQL, Symfony CLI.

## Installation
1. `composer install`
2. Créer `.env.local` : `DATABASE_URL="mysql://UTILISATEUR:MOTDEPASSE@127.0.0.1:3306/quai_antique?serverVersion=8.0"`
3. `php bin/console doctrine:database:create`
4. `php bin/console doctrine:migrations:migrate`
5. `symfony server:start` (API sur http://127.0.0.1:8000, documentation sur /api/doc)

## Données de départ
```sql
INSERT INTO restaurant (name, description, am_opening_time, pm_opening_time, max_guest, created_at)
VALUES ('Quai Antique', 'Restaurant à Chambéry', '["12:00","14:00"]', '["19:00","21:00"]', 40, NOW());
INSERT INTO category (title) VALUES ('Entrées'), ('Plats'), ('Desserts');
```

## Créer le compte administrateur
S'inscrire depuis le site, puis :
```sql
UPDATE user SET roles = '["ROLE_ADMIN"]' WHERE email = 'admin@exemple.fr';
```

## Droits
- Public : carte, galerie, informations du restaurant, disponibilités
- Client : compte et réservations
- Administrateur : gestion des plats, photos et restaurant
