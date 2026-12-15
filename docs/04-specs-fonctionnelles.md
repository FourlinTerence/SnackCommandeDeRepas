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

| ID | Cas d'utilisation | User Story |
| :--- | :--- | :--- |
| **US-C1** | Consulter les plats du jour | En tant que **client**, je veux consulter la liste des plats du jour (disponibles et indisponibles) afin de connaître l'offre du snack et choisir mon repas. |
| **US-C2** | Voir détails et options d'un plat | En tant que **client** (notamment allergique), je veux ouvrir la fiche détaillée d'un plat afin de vérifier sa description, ses allergènes et choisir mes options avant de commander. |
| **US-C3** | Ajouter des plats au panier | En tant que **client**, je veux créer un panier avec plusieurs plats et quantités afin de passer une commande pour moi et mes collègues en une seule fois. |
| **US-C4** | Valider la commande sans compte | En tant que **client**, je veux valider ma commande en saisissant uniquement mon nom, mon prénom et mon numéro de téléphone afin de commander rapidement sans créer de compte. |
| **US-C5** | Envoyer confirmation web | En tant que **client**, je veux être prévenu par notification web si ma commande est bien prise en compte (ou exceptionnellement refusée) afin d'éviter de me déplacer pour rien et de perdre du temps. |

### 👨‍🍳 Côté Gérant (M. Payet)

| ID | Cas d'utilisation | User Story |
| :--- | :--- | :--- |
| **US-G1** | Gérer les fiches repas | En tant que **gérant**, je veux créer, modifier et réutiliser les fiches repas depuis mon support afin de mettre à jour la carte du jour facilement sans tout ressaisir. |
| **US-G2** | Modifier la disponibilité | En tant que **gérant**, je veux marquer rapidement un plat comme « indisponible » depuis mon téléphone afin de ne plus recevoir de commandes dessus, tout en le laissant visible aux clients. |
| **US-G3** | Consulter les commandes du jour | En tant que **gérant**, je veux voir les commandes des clients à l'avance et être averti à chaque nouvelle commande afin de gagner du temps et de cuisiner sans répondre au téléphone. |
| **US-G4** | Marquer « non retirée » | En tant que **gérant**, je veux pouvoir suivre le statut des commandes et marquer celles qui n'ont pas été récupérées afin de limiter les pertes malgré l'absence de paiement à l'avance. |

---

## ✅ Tableau des critères d'acceptation

| ID | User Story | Scénario | Étant donné (contexte) | Quand (action) | Alors (résultat attendu) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **CA-01** | **US-C1** | Affichage de la carte du jour | Le client accède au site (QR code ou lien Facebook/Instagram). | Il consulte la page des plats du jour. | Les plats du jour (3 en semaine, 4 le vendredi) s'affichent avec photo lisible sur mobile, nom, prix et statut. |
| **CA-02** | **US-C1** | Affichage d'un plat épuisé | Un plat du jour a été marqué « Indisponible » par le gérant. | Le client consulte la carte du jour. | Le plat reste affiché avec la mention « Indisponible » et le bouton de commande est bloqué. |
| **CA-03** | **US-C2** | Ouverture de la modale plat | Le client consulte les plats du jour. | Il clique sur la carte d'un plat. | Une modale s'ouvre avec description, allergènes, choix d'options (ex. piment) et quantité. |
| **CA-04** | **US-C2 / US-C3** | Exclusion des boissons | Le client parcourt un plat ou son panier. | Il consulte les choix disponibles. | Aucune boisson n'est proposée en ligne (vente sur place au retrait uniquement). |
| **CA-05** | **US-C3** | Gestion du panier multi-repas | Le client commande pour lui et ses collègues. | Il ajoute plusieurs plats, ajuste les quantités ou retire un plat. | Le panier met à jour la liste et affiche le montant total à régler en espèces sur place. |
| **CA-06** | **US-C4** | Validation sans compte client | Le panier contient au moins un plat et le créneau est ouvert (**9 h–11 h** ou **16 h–19 h** si actif). | Le client saisit nom, prénom et téléphone puis valide. | La commande est enregistrée sans compte ni paiement en ligne, avec mention d'information sur les données et rappel du paiement au retrait. |
| **CA-07** | **US-C4** | Formulaire client incomplet | Le client tente de valider son panier. | Le nom, le prénom ou le téléphone est manquant ou invalide. | La validation est bloquée et un message d'erreur indique les champs à corriger. |
| **CA-08** | **US-C4** | Commande hors créneau horaire | Le client visite le site en dehors des plages d'ouverture des commandes. | Il souhaite valider une commande. | La validation est désactivée et les horaires de commande autorisés sont clairement affichés. |
| **CA-09** | **US-C5** | Confirmation par notification web | Le client valide une commande dont les plats sont disponibles. | La commande est enregistrée par l'application. | Une confirmation s'affiche et le client reçoit une notification web de prise en compte. |
| **CA-10** | **US-C5** | Plat épuisé juste avant validation | Un plat du panier vient de passer en « Indisponible ». | Le client clique sur valider sa commande. | La commande est bloquée et un message invite le client à modifier son choix vers un plat disponible. |
| **CA-11** | **US-G1** | Gestion des fiches repas | Le gérant est sur son interface de gestion (mobile ou autre support). | Il crée, modifie ou réutilise une fiche (nom, photo, prix, description, allergènes, options). | La carte côté client est mise à jour immédiatement avec les nouvelles informations. |
| **CA-12** | **US-G2** | Passage rapide en indisponible | Un plat n'est plus disponible en cuisine. | Le gérant bascule son statut sur « Indisponible » depuis son mobile. | Le plat passe aussitôt en indisponible côté client et ne peut plus être commandé. |
| **CA-13** | **US-G3** | Suivi des commandes du jour | Le gérant a la page « Commandes du jour » ouverte sur son téléphone. | Une nouvelle commande est validée par un client. | La commande apparaît avec nom, prénom, téléphone, plats et quantités, accompagnée d'un signal sonore *(proposition à confirmer)*. |
| **CA-14** | **US-G4** | Statut retrait et rétention 30 jours | Une commande figure dans la liste du jour. | Le client vient ou non la récupérer, puis après 30 jours. | Le gérant peut marquer la commande « Retirée » ou « Non retirée », et les commandes de plus de 30 jours sont supprimées *(propositions à confirmer)*. |

