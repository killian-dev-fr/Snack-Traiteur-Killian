# 06 · Cahier de recette — Snack Ti Payet

Ce cahier de recette regroupe l'ensemble des cas de test correspondant aux critères d'acceptation du **MVP** (`04-specs-fonctionnelles.md`), aux règles de gestion (`RG`) et aux exigences non fonctionnelles (`ENF`).

* **Environnement de test :** Navigateur mobile (ou mode responsive `360px–414px` via `F12`) sur serveur local ou préproduction.
* **Légende des statuts :** `À tester` · `OK` · `KO` · `Bloqué`

---

## 1. Parcours Client (Front-office)

| Id | US liée | Étapes | Résultat attendu | Obtenu | Statut |
| --- | --- | --- | --- | --- | --- |
| **R-01** | **US-01** Voir les plats du jour | 1. Ouvrir l'URL de l'application sur téléphone (ou scanner le QR code).<br>2. Consulter la carte du jour. | Le plat disponible « Boeuf Mijoté » s'affiche avec sa photo et le prix **9,50 €**, sans demande de connexion. | — | À tester |
| **R-02** | **US-02** Allergènes | 1. Ouvrir la fiche du plat « Cari poisson » (contenant du poisson).<br>2. Vérifier un plat sans allergène majeur. | La fiche affiche « **Gluten** » dans la liste des allergènes. Un plat sans allergène affiche « Aucun allergène majeur » (`RG-05`). | — | À tester |
| **R-03** | **US-03** Plat épuisé | 1. Depuis l'admin, marquer un plat comme épuisé.<br>2. Actualiser la carte côté client. | Le plat est affiché « **Épuisé** » et le bouton « Ajouter » est désactivé (`RG-02`). | — | À tester |
| **R-04** | **US-04** Panier | 1. Partir d'un panier vide.<br>2. Ajouter 2 «Boeuf Mijoté » à 9,50 €. | Le panier affiche **2 articles** et un total exact de **19.00 €**. | — | À tester |
| **R-05** | **US-05** Coordonnées obligatoires | 1. Ajouter un plat au panier.<br>2. Remplir Nom et Prénom.<br>3. Laisser le téléphone vide et valider. | La commande est refusée et le message « **Le téléphone est obligatoire** » s'affiche (`RG-03`). | — | À tester |
| **R-06** | **US-06** Service midi ou soir | 1. Passer une commande entre 9 h 00 et 11 h 00 (ou 16 h 00 et 19 h 00). | La commande est enregistrée automatiquement pour le service du **midi** (ou du **soir** selon l'heure). | — | À tester |
| **R-07** | **US-07** Confirmation | 1. Remplir un panier valide.<br>2. Saisir Nom, Prénom et un téléphone à 10 chiffres.<br>3. Cliquer sur valider. | L'écran affiche « **Commande n° X reçue, à retirer et payer en espèces au snack** » (`RG-04`). | — | À tester |
| **R-08** | **US-08** Commandes fermées | 1. Ouvrir l'application en dehors des créneaux (ex. à 11 h 15 ou 15 h 00). | Le message « **Commandes du midi fermées, réouverture à 16 h** » (ou équivalent) s'affiche et il est impossible de valider (`RG-01`). | — | À tester |
| **R-09** | **RG-06** Plafond barquettes | 1. Tenter d'ajouter plus de 10 barquettes dans le même panier et valider. | Le système bloque ou refuse la commande au-delà de **10 barquettes**. | — | À tester |

---

## 2. Parcours Gérant (Back-office)

| Id | US liée | Étapes | Résultat attendu | Obtenu | Statut |
| --- | --- | --- | --- | --- | --- |
| **R-10** | **US-18** Connexion sécurisée | 1. En navigation privée (non connecté), accéder à `/admin` ou à la gestion des plats. | Le visiteur est automatiquement redirigé vers la page de connexion `/login`. | — | À tester |
| **R-11** | **US-10** Fiche plat | 1. Se connecter en tant que gérant.<br>2. Créer « Rougail saucisse » à **8,50 €** avec une photo et ses allergènes.<br>3. Ouvrir le menu côté client. | Le plat apparaît correctement dans le menu des clients avec sa photo, son prix et ses allergènes. | — | À tester |
| **R-12** | **US-12** Plat épuisé | 1. Se connecter en tant que gérant.<br>2. Marquer le plat « Cari poisson » comme épuisé en un clic. | Côté client, il n'est plus possible d'ajouter « Cari poisson » au panier. | — | À tester |
| **R-13** | **US-14** Commandes du jour | 1. Passer une commande client (ex. Sarah Hoarau, `0692 12 34 56`, 1 « Cari poulet »).<br>2. Ouvrir « Commandes du jour » côté gérant. | La commande s'affiche avec le **nom**, le **prénom**, le **téléphone** et le **contenu** exact de la commande. | — | À tester |
| **R-14** | **US-15** Alerte sonore *(Should)* | 1. Laisser la page « Commandes du jour » ouverte.<br>2. Passer une nouvelle commande depuis un autre onglet. | La nouvelle commande apparaît sans recharger la page et un **son** est joué. | — | À tester |
| **R-15** | **US-17** Statut commande *(Should)* | 1. Sur une commande du jour, cliquer sur « Retirée » puis tester « Non retirée ». | Le statut de la commande est bien mis à jour et conservé après actualisation. | — | À tester |

---

## 3. Règles transverses & exigences non fonctionnelles

| Id | Exigence / Règle | Étapes | Résultat attendu | Obtenu | Statut |
| --- | --- | --- | --- | --- | --- |
| **R-16** | **RG-07 / ENF-05** Purge RGPD 30 jours | 1. Exécuter `php bin/console app:purge-commandes` avec une commande de test datant de +30 jours.<br>2. Vérifier le formulaire client. | Les commandes de plus de **30 jours** sont supprimées de la base. Une mention RGPD est visible sur le formulaire. | — | À tester |
| **R-17** | **ENF-03** Accessibilité mobile | 1. Ouvrir l'application en mode mobile (`360px`).<br>2. Inspecter la taille du texte et des boutons. | Texte **≥ 16 px**, gros boutons tactiles et contraste suffisant sans zoomer. | — | À tester |
| **R-18** | **ENF-04** Performance & photos | 1. Uploader une photo de plat côté gérant.<br>2. Vérifier le poids du fichier généré et le temps d'affichage. | Photo redimensionnée/compressée **< 200 Ko** et menu affiché rapidement (< 2 s). | — | À tester |

---

## 4. Tests automatisés (vérification technique)

| Id | Commande | Résultat attendu | Obtenu | Statut |
| --- | --- | --- | --- | --- |
| **T-01** | `php bin/console lint:container` | `[OK] The container was linted successfully` | OK | OK |
| **T-02** | `php bin/console lint:twig templates/` | `[OK] All 12 Twig files contain valid syntax` | OK (12 fichiers) | OK |
| **T-03** | `php bin/console lint:yaml config/` | `[OK] All 26 YAML files contain valid syntax` | OK (26 fichiers) | OK |
| **T-04** | `php bin/phpunit` | `OK (10 tests, 106 assertions)` | OK (10 tests, 106 assertions) | OK |

---

## 5. Bilan de recette

* **Total cas manuels :** 18
* **Validés (OK) :** 0
* **En anomalie (KO) :** 0
* **Restants à tester :** 18
* **Décision de mise en production :** *En attente de validation finale.*