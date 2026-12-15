# Spécifications fonctionnelles

---

## 🎯 Diagramme de cas d'utilisation (UML)

![Diagramme de cas d'utilisation — Snack Ti Payet](./assets/diagramme-cas-utilisation.png)

> Source vectorielle : [diagramme-cas-utilisation.svg](./assets/diagramme-cas-utilisation.svg)

---

## 👥 Acteurs et cas d'utilisation

| Acteur | Cas d'utilisation | Détails |
| :--- | :--- | :--- |
| **Client** | Consulter les plats du jour | Visualisation de la carte (3 caris en semaine, 4 le vendredi), y compris les plats indisponibles qui restent visibles. |
| **Client** | Voir détails et options d'un plat *(«extend»)* | Ouverture d'une fenêtre modale affichant la description complète, les allergènes, les options (ex. piment) et le choix de quantité. |
| **Client** | Ajouter des plats au panier | Sélection des plats et quantités sans ajout de boissons (commandées sur place au retrait). |
| **Client** | Valider la commande | Sans création de compte, sur les créneaux **9 h–11 h** (midi) et **16 h–19 h** (soir, à confirmer dans le MVP) ; paiement en espèces au retrait. |
| **Client** | Saisir nom, prénom et téléphone *(«include»)* | Coordonnées obligatoires lors de la validation dans le panier. |
| **Gérant (M. Payet)** | Gérer les fiches repas | Créer, réutiliser et modifier les fiches (nom, photo, prix, courte description, allergènes). |
| **Gérant (M. Payet)** | Modifier la disponibilité | Indiquer manuellement quand un plat n'est plus disponible. |
| **Gérant (M. Payet)** | Consulter les commandes du jour | Suivi des commandes sur mobile (nom, prénom, téléphone, plats) avec alerte sonore proposée. |
| **Gérant (M. Payet)** | Marquer « non retirée » *(«extend»)* | Action proposée pour signaler les commandes non récupérées sur place. |
| **Notification web** | Envoyer confirmation web *(«include»)* | Notification web envoyée au client lors de la validation de sa commande. |


---

## 📝 User Stories

### 👤 Côté Client

| ID | Cas d'utilisation | User Story | Critères d'acceptation |
| :--- | :--- | :--- | :--- |
| **US-C1** | Consulter les plats du jour | En tant que **client**, je veux consulter la liste des plats du jour (disponibles et indisponibles) afin de connaître l'offre du snack et choisir mon repas. | • Affichage des plats du jour (3 en semaine, 4 le vendredi) avec nom, photo, prix et statut.<br>• Les plats épuisés restent visibles avec la mention « Indisponible » et ne peuvent pas être commandés. |
| **US-C2** | Voir détails et options d'un plat | En tant que **client** (notamment allergique), je veux ouvrir la fiche détaillée d'un plat afin de vérifier sa description, ses allergènes et choisir mes options avant de commander. | • Le clic sur une carte ouvre une modale avec description, allergènes, options (ex. piment) et quantité.<br>• Aucune boisson n'est proposée à la commande (vente sur place uniquement). |
| **US-C3** | Ajouter des plats au panier | En tant que **client**, je veux créer un panier avec plusieurs plats et quantités afin de passer une commande pour moi et mes collègues en une seule fois. | • Ajout, modification des quantités et suppression d'articles dans le panier.<br>• Affichage du récapitulatif et du total à payer sur place. |
| **US-C4** | Valider la commande sans compte | En tant que **client**, je veux valider ma commande en saisissant uniquement mon nom, mon prénom et mon numéro de téléphone afin de commander rapidement sans créer de compte. | • Champs obligatoires : nom, prénom, téléphone (+ mention d'information sur les données).<br>• Validation active uniquement sur les créneaux **9 h–11 h** (et **16 h–19 h** si inclus dans le MVP).<br>• Rappel clair du paiement **en espèces au retrait**. |
| **US-C5** | Envoyer confirmation web | En tant que **client**, je veux être prévenu par notification web si ma commande est bien prise en compte (ou exceptionnellement refusée) afin d'éviter de me déplacer pour rien et de perdre du temps. | • Confirmation automatique dès la validation si les plats sont toujours disponibles, avec notification web.<br>• En cas d'indisponibilité exceptionnelle, notification claire permettant de commander autre chose. |

### 👨‍🍳 Côté Gérant (M. Payet)

| ID | Cas d'utilisation | User Story | Critères d'acceptation |
| :--- | :--- | :--- | :--- |
| **US-G1** | Gérer les fiches repas | En tant que **gérant**, je veux créer, modifier et réutiliser les fiches repas depuis mon support afin de mettre à jour la carte du jour facilement sans tout ressaisir. | • Édition du nom, de la photo, du prix, de la description, des allergènes et des options.<br>• Réutilisation des fiches existantes d'un jour ou d'une semaine à l'autre. |
| **US-G2** | Modifier la disponibilité | En tant que **gérant**, je veux marquer rapidement un plat comme « indisponible » depuis mon téléphone afin de ne plus recevoir de commandes dessus, tout en le laissant visible aux clients. | • Changement de statut en un clic (*Disponible* / *Indisponible*).<br>• Blocage immédiat de l'ajout au panier côté client dès qu'un plat passe en indisponible. |
| **US-G3** | Consulter les commandes du jour | En tant que **gérant**, je veux voir les commandes des clients à l'avance et être averti à chaque nouvelle commande afin de gagner du temps et de cuisiner sans répondre au téléphone. | • Page « Commandes du jour » lisible sur mobile (nom, prénom, téléphone, plats et quantités).<br>• Alerte sonore à chaque nouvelle commande *(proposition à confirmer avec le client)*. |
| **US-G4** | Marquer « non retirée » | En tant que **gérant**, je veux pouvoir suivre le statut des commandes et marquer celles qui n'ont pas été récupérées afin de limiter les pertes malgré l'absence de paiement à l'avance. | • Statut modifiable sur chaque commande (*Confirmée*, *Retirée*, *Non retirée*).<br>• Purge automatique des commandes au bout de 30 jours *(proposition à confirmer)*. |

