# 04 · Spécifications fonctionnelles

## Acteurs

| Acteur | Type | Rôle |
| --- | --- | --- |
| Client | Principal | Consulte le menu et passe commande, sans compte |
| Gérant | Principal | Gère les plats, les disponibilités et les commandes, avec un compte |

## Diagramme de cas d'utilisation

```mermaid
flowchart LR
    client["Client"]
    gerant["Gérant"]
    subgraph app["Application de commande du snack"]
        uc1(["Consulter le menu du jour"])
        uc2(["Passer une commande"])
        uc3(["Saisir ses coordonnées"])
        uc4(["Se connecter"])
        uc5(["Gérer les plats"])
        uc6(["Gérer les disponibilités"])
        uc7(["Suivre les commandes du jour"])
    end
    client --- uc1
    client --- uc2
    uc2 -.->|«include»| uc3
    gerant --- uc5
    gerant --- uc6
    gerant --- uc7
    uc5 -.->|«include»| uc4
    uc6 -.->|«include»| uc4
    uc7 -.->|«include»| uc4
```

Le même diagramme en PlantUML (rendu sur plantuml.com ou dans l'extension PlantUML de VS Code) :

```plantuml
@startuml
left to right direction
actor Client
actor "Gérant" as Gerant
rectangle "Application de commande du snack" {
  usecase "Consulter le menu du jour" as UC1
  usecase "Passer une commande" as UC2
  usecase "Saisir ses coordonnées" as UC3
  usecase "Se connecter" as UC4
  usecase "Gérer les plats" as UC5
  usecase "Gérer les disponibilités" as UC6
  usecase "Suivre les commandes du jour" as UC7
}
Client --> UC1
Client --> UC2
UC2 ..> UC3 : <<include>>
Gerant --> UC5
Gerant --> UC6
Gerant --> UC7
UC5 ..> UC4 : <<include>>
UC6 ..> UC4 : <<include>>
UC7 ..> UC4 : <<include>>
@enduml
```

## User stories par cas d'utilisation

Priorités MoSCoW : **M** Must, **S** Should, **C** Could, **W** Won't.

### Consulter le menu du jour

| Id | User story | Priorité |
| --- | --- | --- |
| US-01 | En tant que client, je veux voir les plats du jour avec photo et prix afin de choisir rapidement | M |
| US-02 | En tant que client attentif aux allergènes, je veux voir les allergènes de chaque plat afin de commander sans risque | M |
| US-03 | En tant que client, je veux voir qu'un plat est épuisé afin de ne pas le choisir pour rien | M |

### Passer une commande (inclut « Saisir ses coordonnées »)

| Id | User story | Priorité |
| --- | --- | --- |
| US-04 | En tant que client, je veux ajouter des plats à un panier et voir le total afin de connaître le prix exact | M |
| US-05 | En tant que client, je veux donner mon nom, mon prénom et mon téléphone sans créer de compte afin de commander vite | M |
| US-06 | En tant que client, je veux choisir le service (midi ou soir) afin de retirer ma commande au bon moment | M |
| US-07 | En tant que client, je veux voir une confirmation avec un numéro de commande afin d'être sûr qu'elle est reçue | M |
| US-08 | En tant que client, je veux être prévenu quand les commandes sont fermées afin de ne pas commander trop tard | M |
| US-09 | En tant que client, je veux annuler ma commande afin de prévenir le gérant si je ne viens pas | C |

### Gérer les plats

| Id | User story | Priorité |
| --- | --- | --- |
| US-10 | En tant que gérant, je veux créer et modifier une fiche plat (nom, photo, prix, description, allergènes) afin de tenir mon menu à jour seul | M |
| US-11 | En tant que gérant, je veux masquer un plat sans le supprimer afin de le reproposer plus tard | S |

### Gérer les disponibilités

| Id | User story | Priorité |
| --- | --- | --- |
| US-12 | En tant que gérant, je veux marquer un plat épuisé en un geste afin d'arrêter les commandes de ce plat | M |
| US-13 | En tant que gérant, je veux fixer une quantité par plat afin que le plat s'épuise tout seul | S |

### Suivre les commandes du jour

| Id | User story | Priorité |
| --- | --- | --- |
| US-14 | En tant que gérant, je veux voir les commandes du jour avec le nom, le prénom et le téléphone afin de préparer les barquettes | M |
| US-15 | En tant que gérant, je veux entendre un son à chaque nouvelle commande afin de ne pas surveiller l'écran | S |
| US-16 | En tant que gérant, je veux voir le total de barquettes par plat afin de savoir combien préparer | S |
| US-17 | En tant que gérant, je veux marquer une commande « retirée » ou « non retirée » afin de repérer les clients qui ne viennent pas | S |

### Se connecter

| Id | User story | Priorité |
| --- | --- | --- |
| US-18 | En tant que gérant, je veux me connecter avec un e-mail et un mot de passe afin que personne d'autre ne modifie mon menu | M |

### Écarté (Won't)

| Id | Demande | Raison |
| --- | --- | --- |
| W-01 | Paiement en ligne | Refusé par le client : espèces au retrait |
| W-02 | Livraison | Hors périmètre, demandée en cours de réunion |
| W-03 | Compte client | Le client ne veut pas obliger ses clients à s'inscrire |

## Critères d'acceptation des user stories Must

**US-01 · Voir les plats du jour**
```
Étant donné un plat disponible « Cari poulet » à 9 €
Quand le client ouvre l'application
Alors il voit « Cari poulet », sa photo et le prix 9,00 €
```

**US-02 · Allergènes**
```
Étant donné un plat « Cari poisson » qui contient du poisson
Quand le client ouvre la fiche du plat
Alors il voit « Poisson » dans la liste des allergènes
```

**US-03 · Plat épuisé**
```
Étant donné un plat marqué épuisé par le gérant
Quand le client consulte le menu
Alors le plat est affiché « Épuisé » et le bouton « Ajouter » est désactivé
```

**US-04 · Panier**
```
Étant donné un panier vide et un « Cari poulet » à 9 €
Quand le client ajoute 2 « Cari poulet »
Alors le panier affiche 2 articles et un total de 18,00 €
```

**US-05 · Coordonnées**
```
Étant donné un panier non vide
Quand le client valide sans numéro de téléphone
Alors la commande est refusée et le message « Le téléphone est obligatoire » s'affiche
```

**US-06 · Service midi ou soir**
```
Étant donné qu'il est 10 h
Quand le client valide sa commande
Alors la commande est enregistrée pour le service du midi
```

**US-07 · Confirmation**
```
Étant donné un panier valide et des coordonnées complètes
Quand le client valide
Alors il voit « Commande n° 27 reçue, à retirer et payer en espèces au snack »
```

**US-08 · Commandes fermées**
```
Étant donné qu'il est 11 h 15
Quand le client ouvre l'application
Alors il voit « Commandes du midi fermées, réouverture à 16 h » et ne peut pas valider
```

**US-10 · Fiche plat**
```
Étant donné un gérant connecté
Quand il crée « Rougail saucisse » à 8,50 € avec une photo et ses allergènes
Alors le plat apparaît dans le menu des clients
```

**US-12 · Plat épuisé**
```
Étant donné un plat « Cari poisson » disponible
Quand le gérant le marque épuisé
Alors les clients ne peuvent plus l'ajouter au panier
```

**US-14 · Commandes du jour**
```
Étant donné une commande de Sarah Hoarau, 0692 12 34 56, pour 1 « Cari poulet »
Quand le gérant ouvre « Commandes du jour »
Alors il voit le nom, le prénom, le téléphone et le contenu de la commande
```

**US-18 · Connexion**
```
Étant donné un visiteur non connecté
Quand il ouvre la page de gestion des plats
Alors il est renvoyé vers la page de connexion
```

## Règles de gestion

| Id | Règle |
| --- | --- |
| RG-01 | Commandes du midi ouvertes de 9 h à 11 h, du soir de 16 h à 19 h. En dehors, impossible de valider. |
| RG-02 | Un plat épuisé ou masqué ne peut pas être ajouté au panier. |
| RG-03 | Nom, prénom et téléphone (10 chiffres) sont obligatoires. |
| RG-04 | Paiement en espèces au retrait uniquement. |
| RG-05 | Chaque plat affiche ses allergènes, même s'il n'en contient aucun (« Aucun allergène majeur »). |
| RG-06 | Une commande contient au plus 10 barquettes (limite anti-abus, à valider avec le client). |
| RG-07 | Les commandes de plus de 30 jours sont supprimées (RGPD). |

## Exigences non fonctionnelles

| Id | Exigence | D'où elle vient |
| --- | --- | --- |
| ENF-01 | Aucun coût récurrent : hébergement gratuit, budget de 400 € en une fois | Contrainte du client |
| ENF-02 | Utilisable sur téléphone, sans application à installer | Accès par QR code |
| ENF-03 | Lisible par des clients peu à l'aise : texte de 16 px minimum, gros boutons, contraste suffisant (RGAA) | Persona Gilbert |
| ENF-04 | Menu affiché en moins de 2 s en 4G, photos de moins de 200 Ko | Clients pressés, éco-conception |
| ENF-05 | Données clients limitées au nécessaire, mention d'information, suppression après 30 jours (RGPD) | Nom et téléphone collectés |
| ENF-06 | Allergènes affichés pour chaque plat | Obligation d'information |
| ENF-07 | Le gérant gère tout seul, sans formation, depuis son téléphone | Gérant seul, non technique |

## Périmètre du MVP

Le MVP contient les user stories **Must** : US-01 à US-08, US-10, US-12, US-14 et US-18 (12 US).

Story map : la ligne de coupe passe sous les Must. Les Should (son, quantités, total par plat, retirée / non retirée) viennent juste après si le temps le permet.
