# 🍔 Snack Ti Payet — Application de gestion de snack

Application web **mobile-first** conçue pour la gestion quotidienne du snack **Snack Ti Payet** (carte du jour, prise de commandes, suivi en temps réel et interface d'administration sécurisée).

Développée avec un budget de **0 €/mois** (hébergement gratuit sur InfinityFree), une optimisation pour les connexions **4G à faible débit** (temps de chargement cible `< 2s`) et une conformité **RGPD** stricte.

---

## ✨ Fonctionnalités principales

### Côté client (Front-office)
* **Consultation de la carte du jour** : affichage clair et rapide des plats disponibles, adapté en priorité aux smartphones.
* **Prise de commande** : ajout de plats au panier et validation simple de la commande (`commande` et `ligne_commande`).
* **Optimisation mobile & bas débit** : interface légère grâce à Tailwind CSS (via AssetMapper) pour un chargement rapide en mobilité.

### Côté gérant (Back-office `/admin`)
* **Tableau de bord sécurisé** : accès réservé à l'administrateur (**M. Payet**).
* **Gestion des plats et de la carte** : ajout, modification et suppression de plats avec gestion des photos (`public/uploads/`).
* **Alertes de commandes en temps réel** : suivi dynamique des nouvelles commandes via **AJAX polling**.
* **Fuseau horaire local** : configuré sur `Indian/Reunion` pour l'horodatage des commandes.

### Sécurité & Conformité RGPD
* **Création d'administrateur sécurisée** : commande Symfony dédiée (`app:create-admin`) pour générer le compte administrateur sans mot de passe en dur dans le code.
* **Purge automatique des données** : suppression des données personnelles des commandes après **30 jours** conformément au RGPD.
* **Variables d'environnement** : identifiants de base de données et secrets isolés dans `.env.local` (exclu de Git).

---

## 🛠️ Stack technique

* **Backend** : Symfony 8 (PHP 8.4)
* **Frontend** : Twig, Tailwind CSS (via AssetMapper), JavaScript (AJAX polling)
* **Base de données** : MySQL 8 (Doctrine ORM)
* **Hébergement** : InfinityFree (PHP 8.4, MySQL, déploiement FTP)

---

## 🚀 Installation en local (Développement)

### Prérequis
* PHP 8.4
* Composer
* MySQL 8 (via Laragon, XAMPP, WAMP ou service local)