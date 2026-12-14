# Compte rendu de réunion - Snack Traiteur

## 1. Informations générales
* **Client :** M. Payet (Snack Traiteur)
* **Participants :** M. Payet, Classe CDA 10
* **Support envisagé :** Application web
* **Échéance souhaitée :** Le plus vite possible

---

## 2. Contexte et problématique
* **Organisation actuelle :** M. Payet travaille seul. Sa journée s'articule autour de la préparation en cuisine dès 6h00, de la prise de commandes entre 9h00 et 11h et de la distribution à 12h00. Le snack est ouvert de 10h00 à 14h00 (et jusqu'à 18h00 s'il reste des plats).
* **Volume d'activité :** Environ 200 repas servis chaque midi, répartis sur 4 plats distincts par jour.
* **Problème principal :** Vers 12h00, M. Payet reçoit un afflux constant d'appels et de messages, ce qui lui fait perdre beaucoup de temps.
* **Risques identifiés :** Pendant le traitement d'un client, d'autres clients risquent de partir par manque de temps d'attente.
* **Résultat attendu :** Supprimer les appels téléphoniques pendant le service en redirigeant les clients (via les appels, les messages et un QR Code) vers la plateforme de commande en ligne.

---

## 3. Besoins fonctionnels

### Côté Client (Application Web)
* **Accès :** Via un lien web ou un QR Code qui serait sur les affiches du Snack. Inciter les habitués à passer par le site plutôt que par téléphone.
* **Catalogue du jour :** Visualisation des repas disponibles avec pour chaque fiche : photo, prix, liste des ingrédients et allergènes.
* **Commande :** Sélection des plats, ajout au panier et validation en saisissant uniquement trois informations : **Nom, Prénom et Numéro de téléphone**.
* **Sécurité des stocks :** Impossibilité de valider une commande si la quantité demandée dépasse le stock restant (ex. : bloquer une demande de 10 repas s'il n'en reste que 8).

### Côté Administrateur (M. Payet)
* **Ergonomie :** Interface ultra-simplifiée (principe « 1 bouton »), M. Payet n'étant pas à l'aise avec l'informatique.
L'interface d'administration doit être épurée au maximum (activation/désactivation rapide des 4 plats du jour et lecture claire des commandes) pour s'adapter au rythme de travail d'une personne seule.
* **Gestion des fiches repas :** Création et mise à jour quotidienne des plats (actualisation prévue chaque jour à 10h00, en même temps que la pancarte).
* **Suivi des commandes :** Réception et consultation des commandes directement sur son téléphone.
* **Gestion des ruptures :** Possibilité de désactiver un plat ou de le passer en « indisponible » en plein service dès qu'il est épuisé.

---

## 4. Règles de gestion et contraintes

| Critère | Détail défini en réunion |
| :--- | :--- |
| **Créneaux de commande en ligne** | **Midi :** de 9h00 à 11h00 (dès 12h00, commandes uniquement sur place)<br>**Soir :** de 16h00 à 19h00 |
| **Paiement** | Uniquement en espèces lors du retrait (aucun paiement en ligne sur l'application) |
| **Budget et modèle économique** | **400 € maximum** en paiement unique — aucun abonnement ni coût récurrent accepté |

---

## 5. Points de vigilance pour la suite
* **Hébergement et maintenance :** Le refus catégorique d'un abonnement impose de trouver une solution d'hébergement web gratuite ou incluse dans l'enveloppe initiale de 400 €.

