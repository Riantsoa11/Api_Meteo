🌦️ WeatherBoard API — Projet Symfony 7

WeatherBoard API est une API RESTful développée en Symfony 7 / PHP 8.2 permettant de gérer des prévisions météo (ville, température, condition, date).
Le projet inclut une base de données MySQL, une documentation Swagger, et une protection des routes via clé API.

🧱 1. Prérequis

Avant de démarrer, assure-toi d’avoir installé sur ton système :

Outil	Description	Lien
PHP ≥ 8.2	Langage principal	php.net/downloads

Composer	Gestionnaire de dépendances PHP	getcomposer.org

Symfony CLI	Outil officiel Symfony	symfony.com/download

MySQL	Base de données	mysql.com/downloads

Visual Studio Code	Éditeur de code recommandé	code.visualstudio.com

Postman	Tests d’API HTTP	postman.com/downloads
⚙️ 2. Création du projet Symfony
symfony new Mon_meteo --version=7.0 --webapp
cd Mon_meteo
code .


🧾 Cela crée un nouveau projet Symfony 7 avec les composants essentiels (HTTP, Twig, Routing...).

📦 3. Installation des dépendances

Installe Doctrine (ORM), MakerBundle et les annotations :

composer require orm maker annotations


orm → Gestion des entités et de la base de données

maker → Génération automatique de code (entités, contrôleurs...)

annotations → Support des routes avec attributs PHP

🧩 4. Configuration de la base de données
🔧 Modifier le fichier .env à la racine :
DATABASE_URL="mysql://root:@127.0.0.1:3306/meteo_db?serverVersion=8.0"


💡 Remplace root et le mot de passe selon ta configuration MySQL locale.

🗃️ Créer la base de données :
php bin/console doctrine:database:create

🧱 5. Création de l’entité Forecast

Génère l’entité avec :

php bin/console make:entity Forecast


Ajoute les champs suivants :

Champ	Type	Description
city	string(255)	Nom de la ville
temperature	float	Température en °C
weatherCondition	string(255)	Condition météo (ex : Ensoleillé)
date	datetime	Date de la prévision
🔁 Génération et migration de la table :
php bin/console make:migration
php bin/console doctrine:migrations:migrate


💡 Cela crée la table forecast dans ta base meteo_db.

🌤️ 6. Création du contrôleur API

Crée ton contrôleur :

php bin/console make:controller Api/ForecastController


Puis colle ce code complet :
📄 src/Controller/Api/ForecastController.php

<?php

namespace App\Controller\Api;

use App\Entity\Forecast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/api/forecasts')]
final class ForecastController extends AbstractController
{
    // 🟢 ROUTE PUBLIQUE : GET /api/forecasts
    #[Route('', methods: ['GET'])]
    public function index(EntityManagerInterface $em): JsonResponse
    {
        $forecasts = $em->getRepository(Forecast::class)->findAll();

        $data = array_map(fn(Forecast $f) => [
            'id' => $f->getId(),
            'city' => $f->getCity(),
            'temperature' => $f->getTemperature(),
            'weatherCondition' => $f->getWeatherCondition(),
            'date' => $f->getDate()->format('Y-m-d'),
        ], $forecasts);

        return $this->json($data);
    }

    // 🔐 ROUTE PROTÉGÉE : GET /api/forecasts/{id}
    #[Route('/{id}', methods: ['GET'])]
    public function show(Forecast $forecast = null, Request $request): JsonResponse
    {
        if (!$this->isValidApiKey($request)) {
            return $this->json(['error' => 'Invalid or missing API key'], 401);
        }

        if (!$forecast) {
            return $this->json(['error' => 'Forecast not found'], 404);
        }

        return $this->json([
            'id' => $forecast->getId(),
            'city' => $forecast->getCity(),
            'temperature' => $forecast->getTemperature(),
            'weatherCondition' => $forecast->getWeatherCondition(),
            'date' => $forecast->getDate()->format('Y-m-d'),
        ]);
    }

    // 🔐 ROUTE PROTÉGÉE : POST /api/forecasts
    #[Route('', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->isValidApiKey($request)) {
            return $this->json(['error' => 'Invalid or missing API key'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!$data || !isset($data['city'], $data['temperature'], $data['weatherCondition'], $data['date'])) {
            return $this->json(['error' => 'Invalid or missing fields'], 400);
        }

        $forecast = (new Forecast())
            ->setCity($data['city'])
            ->setTemperature($data['temperature'])
            ->setWeatherCondition($data['weatherCondition'])
            ->setDate(new \DateTime($data['date']));

        $em->persist($forecast);
        $em->flush();

        return $this->json([
            'message' => 'Forecast created successfully',
            'id' => $forecast->getId(),
        ], 201);
    }

    // 🔐 ROUTE PROTÉGÉE : DELETE /api/forecasts/{id}
    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(Forecast $forecast = null, EntityManagerInterface $em, Request $request): JsonResponse
    {
        if (!$this->isValidApiKey($request)) {
            return $this->json(['error' => 'Invalid or missing API key'], 401);
        }

        if (!$forecast) {
            return $this->json(['error' => 'Forecast not found'], 404);
        }

        $em->remove($forecast);
        $em->flush();

        return $this->json(['message' => 'Forecast deleted successfully']);
    }

    private function isValidApiKey(Request $request): bool
    {
        $apiKey = $request->headers->get('X-API-KEY');
        $validKey = $_ENV['API_KEY'] ?? null;
        return $apiKey === $validKey;
    }
}

🔑 7. Configuration de la clé API

Dans ton fichier .env, ajoute :

API_KEY=123456789ABCDEF


Cette clé est utilisée pour authentifier les routes protégées (GET{id}, POST, DELETE).

📘 8. Documentation Swagger

Installe la documentation API :

composer require nelmio/api-doc-bundle


Ajoute le fichier suivant :
📄 config/routes/nelmio_api_doc.yaml

nelmio_api_doc:
    resource: '@NelmioApiDocBundle/Resources/config/routing/swagger.yaml'
    prefix: /api/docs


👉 Accède ensuite à la documentation :
http://127.0.0.1:8000/api/docs

🌍 9. Lancer le serveur Symfony
symfony serve


Ton API tourne sur :
➡️ http://127.0.0.1:8000/api/forecasts

🧪 10. Tester avec Postman
🔹 Header à ajouter pour les routes protégées :
X-API-KEY: 123456789ABCDEF

🔸 Routes disponibles :
Méthode	URL	Auth	Description
GET	/api/forecasts	❌ Publique	Liste toutes les prévisions
GET	/api/forecasts/{id}	✅ Protégée	Récupère une prévision spécifique
POST	/api/forecasts	✅ Protégée	Ajoute une nouvelle prévision
DELETE	/api/forecasts/{id}	✅ Protégée	Supprime une prévision
🔸 Exemple de requête POST :
{
  "city": "Paris",
  "temperature": 22.5,
  "weatherCondition": "Ensoleillé",
  "date": "2025-10-24"
}

🔸 Exemple de réponse GET :
[
  {
    "id": 1,
    "city": "Lyon",
    "temperature": 20.1,
    "weatherCondition": "Partiellement nuageux",
    "date": "2025-10-24"
  }
]

🧭 11. Commandes Symfony utiles
Commande	Description
symfony serve	Lance le serveur local
php bin/console make:entity	Crée une nouvelle entité
php bin/console make:controller	Crée un nouveau contrôleur
php bin/console doctrine:database:create	Crée la base de données
php bin/console make:migration	Crée une migration SQL
php bin/console doctrine:migrations:migrate	Exécute la migration
php bin/console cache:clear	Vide le cache Symfony
php bin/console debug:router	Liste toutes les routes disponibles
📂 12. Structure finale du projet
Mon_meteo/
│
├── config/
│   └── routes/
│       └── nelmio_api_doc.yaml
│
├── src/
│   ├── Controller/
│   │   └── Api/
│   │       └── ForecastController.php
│   └── Entity/
│       └── Forecast.php
│
├── migrations/
├── .env
├── composer.json
└── README.md

🔗 13. Liens utiles
Ressource	Lien
Symfony Docs	https://symfony.com/doc/current/index.html

Composer	https://getcomposer.org

Doctrine ORM	https://www.doctrine-project.org

NelmioApiDocBundle	https://symfony.com/bundles/NelmioApiDocBundle

Postman	https://www.postman.com
🏁 Résumé rapide des étapes

Database: http://localhost/phpmyadmin/index.php?route=/&route=%2F&db=meteo_db&table=forecast

1️⃣ Créer le projet Symfony
2️⃣ Installer les dépendances
3️⃣ Configurer MySQL dans .env
4️⃣ Créer la base et l’entité Forecast
5️⃣ Générer la migration et la table
6️⃣ Créer le contrôleur API
7️⃣ Ajouter la clé API dans .env
8️⃣ Installer et configurer Swagger
9️⃣ Lancer le serveur Symfony
🔟 Tester l’API avec Postman