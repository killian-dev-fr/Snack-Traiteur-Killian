# 05 · Spécifications techniques

Ce document définit l'architecture, les choix d'hébergement, la stack technologique et les règles de sécurité de l'application de commande du **Snack Ti Payet**, en cohérence avec les exigences fonctionnelles et non fonctionnelles (`ENF-01` à `ENF-07`).

## 1. Architecture et hébergement

Pour garantir un **coût récurrent nul (`ENF-01`)**, une **utilisation fluide sur smartphone sans installation (`ENF-02`)** et un **temps d'affichage inférieur à 2 secondes en 4G (`ENF-04`)**, l'application repose sur une architecture **monolithique MVC (Symfony 8)** hébergée sur une plateforme PHP gratuite en Europe.

```mermaid
flowchart LR
    subgraph Client ["Navigateur Mobile / Desktop (Mobile-First)"]
        UI_Client["Interface Client (QR Code / Réseaux sociaux)"]
        UI_Gerant["Interface Gérant (PWA + Stimulus Polling JSON)"]
    end

    subgraph Hebergeur ["Hébergement Mutualisé Europe (Serv00.com)"]
        WebServer["Serveur Web Nginx / Apache (HTTPS)"]
        Symfony["Application Symfony 8 (MVC + API JSON)"]
        DB[("Base de données MySQL 8")]
        Storage["Stockage local public/uploads/plats (WebP)"]
        Cron["Tâche Cron quotidienne (Purge RGPD 30j)"]
    end

    UI_Client <-->|HTTPS| WebServer
    UI_Gerant <-->|HTTPS / Fetch 10s| WebServer
    WebServer <--> Symfony
    Symfony <-->|Doctrine ORM| DB
    Symfony <-->|LiipImagine / GD| Storage
    Cron -.->|bin/console app:purge-commandes| DB
```

### Choix des plateformes d'hébergement

| Composant | Plateforme principale | Solution de secours (Backup) | Justification technique & RGPD |
| --- | --- | --- | --- |
| **Hébergement Web & PHP** | **Serv00.com** (offre gratuite) | **InfinityFree** (offre gratuite) | **0 €/mois.** Serveurs hébergés en Union Européenne (Pologne — conformité RGPD), support natif de **PHP 8.4+**, des extensions **`intl`**, `mbstring`, `pdo_mysql`, `gd`, du certificat SSL gratuit (Let's Encrypt) et d'un temps de réponse rapide sans mise en veille. |
| **Déploiement & Automatisation** | **SSH + Git + Composer** + **Cron** natifs sur Serv00 | Déploiement **FTP** (`vendor/` et assets précompilés) + purge au login gérant | Permet d'installer les dépendances directement sur le serveur, de chauffer le cache Symfony (`cache:warmup`) et d'exécuter automatiquement la commande de nettoyage RGPD chaque nuit. |
| **Base de données** | **MySQL 8 / MariaDB** (inclus) | **MySQL / MariaDB** (inclus) | Base relationnelle standard gérée via **Doctrine Migrations**, largement dimensionnée pour ~200 repas/jour avec purge glissante à 30 jours (< 5 Mo de données). |
| **Nom de domaine** | Sous-domaine gratuit (`*.serv00.net`) ou domaine `.re` / `.fr` | Sous-domaine gratuit ou domaine personnalisé | Le sous-domaine est gratuit ; l'achat éventuel d'un nom de domaine (~10 €/an) est couvert par l'enveloppe initiale de 400 €. |

## 2. Stack technologique (Mobile-First)

### Backend — Framework Symfony 8

* **Langage :** **PHP 8.4+** (prérequis natif de Symfony 8, avec extensions actives : `intl`, `mbstring`, `pdo_mysql`, `gd`, `ctype`, `iconv`).
* **Framework :** **Symfony 8.x** (architecture Modèle-Vue-Contrôleur).
  * **Doctrine ORM & Migrations :** Gestion sécurisée des entités (`Plat`, `Commande`, `LigneCommande`, `User`), prévention native des injections SQL et évolution structurée du schéma MySQL.
  * **Symfony Security (`SecurityBundle`) :** Gestion de la connexion du gérant par e-mail et mot de passe (`US-18`), hachage sécurisé (`auto` / `bcrypt` / `Argon2id`) et contrôle d'accès par rôle (`ROLE_ADMIN` sur `/admin`).
  * **Symfony Validator & Form :** Validation stricte côté serveur des règles métier (`RG-01` à `RG-06`) et protection **CSRF** automatique sur tous les formulaires.

### Frontend — Approche Mobile-First, Twig & AssetMapper

* **Moteur de templates :** **Twig** avec héritage de gabarits (`base.html.twig`), conçu en **Mobile-First** (maquettage pensé prioritairement pour un écran de smartphone `360px–414px`, puis adapté aux tablettes et ordinateurs).
* **Framework CSS sans Node.js (`ENF-03`) :** **Symfony AssetMapper** couplé à **`symfonycasts/tailwind-bundle`** :
  * Compile Tailwind CSS en PHP pur (aucune installation de Node.js/npm nécessaire sur Serv00).
  * Police de base fixée à **`16px` minimum** pour garantir la lisibilité sans zoom (Persona Gilbert).
  * Zones tactiles larges (**minimum `48x48px`**) et contrastes élevés conformes aux critères **RGAA**.
* **Interactivité légère (Symfony UX) :** **Stimulus** (`@hotwired/stimulus` via AssetMapper) pour :
  * Gérer le panier client côté navigateur (`localStorage`) et recalculer les totaux instantanément sans rechargement de page (`US-04`).
  * Piloter le polling AJAX de l'interface gérant.
* **Progressive Web App (PWA) :** Fichier `public/manifest.json` et icône dédiée permettant à M. Payet d'épingler l'application sur l'écran d'accueil de son téléphone en un geste (`ENF-02`).

### Gestion des médias et du temps réel

* **Compression des photos (`US-10`, `ENF-04`) :**
  * Pré-compression côté navigateur avant envoi (redimensionnement max `800px`) combinée à **`liip/imagine-bundle`** (ou traitement PHP **GD**) pour convertir automatiquement les images uploadées en format **WebP** et garantir un poids **inférieur à 150 Ko** dans `public/uploads/plats/`.
* **Alerte sonore des commandes (`US-15`) :**
  * Contrôleur Stimulus dédié sur la page *« Commandes du jour »* interrogeant une route JSON sécurisée (`GET /admin/commandes/check`) toutes les **10 secondes** via `fetch()`. Dès qu'un nouvel identifiant de commande apparaît, le DOM se met à jour et l'API **HTML5 Audio** joue un signal sonore (`public/audio/notification.mp3`).

## 3. Modèle de données (MySQL / Entités Doctrine)

### Schéma relationnel

```mermaid
erDiagram
    PLAT ||--o{ LIGNE_COMMANDE : "est commandé dans"
    COMMANDE ||--|{ LIGNE_COMMANDE : "contient"

    PLAT {
        int id PK "Auto-incrémenté"
        string nom "VARCHAR(100)"
        text description "TEXT NULL"
        decimal prix "DECIMAL(5,2)"
        string photo "VARCHAR(255) NULL"
        string allergenes "VARCHAR(255) NULL"
        boolean est_disponible "TINYINT(1)"
        boolean est_visible "TINYINT(1)"
        int stock_restant "INT NULL"
        datetime created_at "DATETIME_IMMUTABLE"
        datetime updated_at "DATETIME_IMMUTABLE"
    }

    COMMANDE {
        int id PK "Auto-incrémenté (ex: n° 27)"
        string client_nom "VARCHAR(80)"
        string client_prenom "VARCHAR(80)"
        string client_telephone "VARCHAR(10)"
        string service "VARCHAR(10) - MIDI | SOIR"
        string statut "VARCHAR(20) - EN_ATTENTE | RETIREE | NON_RETIREE | ANNULEE"
        decimal montant_total "DECIMAL(6,2)"
        datetime created_at "DATETIME_IMMUTABLE"
        datetime updated_at "DATETIME_IMMUTABLE"
    }

    LIGNE_COMMANDE {
        int id PK "Auto-incrémenté"
        int commande_id FK
        int plat_id FK
        int quantite "INT"
        decimal prix_unitaire "DECIMAL(5,2)"
    }
```

### Description des entités Doctrine

1. **`Plat` (table `plat`)**
   * `id` (`INT AUTO_INCREMENT`, clé primaire).
   * `nom` (`VARCHAR(100)`, `NOT NULL`) : nom du plat (ex. *« Cari poulet »*).
   * `description` (`TEXT`, `NULL`) : courte description du plat.
   * `prix` (`DECIMAL(5,2)`, `NOT NULL`) : prix unitaire en euros.
   * `photo` (`VARCHAR(255)`, `NULL`) : nom du fichier WebP stocké dans `public/uploads/plats/`.
   * `allergenes` (`VARCHAR(255)`, `NULL`) : liste des allergènes majeurs (`RG-05`).
   * `estDisponible` (`BOOLEAN`, défaut `true`) : bascule rapide « Disponible / Épuisé » (`US-12`).
   * `estVisible` (`BOOLEAN`, défaut `true`) : permet de masquer un plat sans le supprimer (`US-11`).
   * `stockRestant` (`INT`, `NULL`) : stock optionnel permettant l'épuisement automatique (`US-13`).
   * `createdAt` / `updatedAt` (`DATETIME_IMMUTABLE`) : horodatage géré par événements Doctrine (`PrePersist` / `PreUpdate`).

2. **`Commande` (table `commande`)**
   * `id` (`INT AUTO_INCREMENT`, clé primaire) : numéro de commande affiché au client (`US-07`).
   * `clientNom` (`VARCHAR(80)`, `NOT NULL`) : nom du client (`RG-03`).
   * `clientPrenom` (`VARCHAR(80)`, `NOT NULL`) : prénom du client (`RG-03`).
   * `clientTelephone` (`VARCHAR(10)`, `NOT NULL`) : téléphone à 10 chiffres (`RG-03`).
   * `service` (`VARCHAR(10)` via Enum PHP `ServiceEnum::MIDI` / `SOIR`, `NOT NULL`) : service attribué selon l'heure (`US-06`).
   * `statut` (`VARCHAR(20)` via Enum PHP `StatutCommandeEnum`, défaut `'EN_ATTENTE'`) : suivi du retrait (`US-09`, `US-17`).
   * `montantTotal` (`DECIMAL(6,2)`, `NOT NULL`) : montant total à régler en espèces (`RG-04`).
   * `createdAt` / `updatedAt` (`DATETIME_IMMUTABLE`) : date et heure de création de la commande.

3. **`LigneCommande` (table `ligne_commande`)**
   * `id` (`INT AUTO_INCREMENT`, clé primaire).
   * `commande` (`ManyToOne` vers `Commande`, `ON DELETE CASCADE`).
   * `plat` (`ManyToOne` vers `Plat`).
   * `quantite` (`INT`, `NOT NULL`) : nombre de barquettes commandées.
   * `prixUnitaire` (`DECIMAL(5,2)`, `NOT NULL`) : prix unitaire figé au moment de la validation.

4. **`User` (table `user` — Administration uniquement)**
   * `id` (`INT AUTO_INCREMENT`, clé primaire).
   * `email` (`VARCHAR(180)`, `UNIQUE`, `NOT NULL`).
   * `roles` (`JSON`, `NOT NULL`) : `["ROLE_ADMIN"]`.
   * `password` (`VARCHAR(255)`, `NOT NULL`) : mot de passe haché.

## 4. Règles métier serveur, sécurité et RGPD

### Contrôles côté serveur (Service `CommandeManager`)

Toutes les règles critiques sont vérifiées côté PHP avant l'enregistrement en base via une **transaction Doctrine (`EntityManagerInterface::wrapInTransaction`)** :

* **Fuseau horaire (`Indian/Reunion`, UTC+4) :** Configuration de `date_default_timezone_set('Indian/Reunion')` dans `public/index.php` (ou utilisation de `new \DateTimeImmutable('now', new \DateTimeZone('Indian/Reunion'))`).
* **Filtrage horaire (`RG-01`) :** Validation autorisée uniquement si l'heure serveur se situe entre **09:00 et 11:00** (attribution automatique `ServiceEnum::MIDI`) ou entre **16:00 et 19:00** (attribution `ServiceEnum::SOIR`). En dehors de ces plages, toute soumission est rejetée avec un message explicite (`US-08`).
* **Disponibilité et plafond (`RG-02`, `RG-06`) :** Vérification en base que chaque plat commandé a `estDisponible = true` et `estVisible = true`, et que la somme totale des quantités de la commande n'excède pas **10 barquettes**.

### Sécurité applicative

* **Protection des routes d'administration (`security.yaml`) :**
  ```yaml
  access_control:
      - { path: ^/admin, roles: ROLE_ADMIN }
  ```
  Toute tentative d'accès à `/admin` par un visiteur non connecté redirige automatiquement vers `/login` (`US-18`).
* **Protection contre les abus :**
  * Jeton **CSRF** obligatoire sur le formulaire de commande et les actions de bascule de disponibilité.
  * Utilisation du composant **`symfony/rate-limiter`** (limitation par adresse IP, ex. max 5 commandes par 15 minutes) pour prévenir les soumissions automatisées ou accidentelles.
  * Confidentialité des données : aucune route publique ne liste les commandes ; après validation, le client consulte uniquement son récapitulatif via un identifiant stocké dans sa session (`SessionInterface`).

### Conformité RGPD (`RG-07` & `ENF-05`)

* **Minimisation et information :** Collecte limitée au nom, prénom et téléphone, accompagnée d'une mention légale d'information directement sous le formulaire de commande.
* **Purge automatique à 30 jours :**
  * Création d'une commande console Symfony dédiée (`src/Command/PurgeCommandesCommand.php`, attribut `#[AsCommand(name: 'app:purge-commandes')]`) supprimant en une requête DQL toutes les commandes antérieures à 30 jours :
    ```php
    $limite = (new \DateTimeImmutable('now', new \DateTimeZone('Indian/Reunion')))->modify('-30 days');
    $em->createQuery('DELETE FROM App\Entity\Commande c WHERE c.createdAt < :limite')
       ->setParameter('limite', $limite)
       ->execute();
    ```
  * Planification quotidienne à **03h00** via le **gestionnaire Cron de Serv00** (`php /usr/home/login/domains/snack-tipayet/bin/console app:purge-commandes`). *(En cas de bascule sur InfinityFree, ce nettoyage est exécuté via un `EventSubscriber` lors de la première connexion quotidienne du gérant).*

## 5. Outils de développement et livraison

* **Environnement local :** PHP 8.4+, Composer, Symfony CLI, MySQL/MariaDB.
* **Gestion de versions :** Git / GitHub (dépôt privé).
* **Déploiement sur Serv00 :**
  1. Connexion SSH et clonage du dépôt Git (activer PHP 8.4 via `devil binexec on` ou la sélection de version PHP dans le panel Serv00).
  2. Configuration du fichier `.env.local` (`APP_ENV=prod`, `APP_DEBUG=0`, `DATABASE_URL=...`).
  3. Installation des dépendances : `composer install --no-dev --optimize-autoloader`.
  4. Compilation des assets Tailwind : `php bin/console tailwind:build --minify` puis `php bin/console asset-map:compile`.
  5. Exécution des migrations : `php bin/console doctrine:migrations:migrate --no-interaction`.
  6. Pointage de la racine web du domaine vers le dossier `public/` de Symfony.
* **Support physique :** Génération d'un **QR Code haute définition (SVG / PDF)** pointant vers l'URL HTTPS de production pour affichage sur le comptoir et la vitrine du snack.