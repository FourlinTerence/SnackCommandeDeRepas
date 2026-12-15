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
