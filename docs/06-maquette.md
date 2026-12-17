# Maquette

---

## 🎨 Lien Figma

👉 **[Ouvrir la maquette sur Figma](https://www.figma.com/design/YOtCcAw5qOv5lSInPafYsj/snackDeMrPayet?node-id=125-1914&p=f)**

> Les images ci-dessous sont des exports de la maquette Figma. Plats, prix, allergènes et coordonnées sont fictifs.

---

## 🧭 Parcours

| Acteur | Parcours |
| :--- | :--- |
| **Client** | Carte du jour → **Voir le plat** (détail, options, quantité) → **Panier** (coordonnées) → **Confirmation** |
| **Gérant (M. Payet)** | Carte du jour → lien **« Espace gérant »** en bas de page → mot de passe → la même carte s'affiche en **mode administrateur** (bandeau + boutons de gestion) → écrans **Repas** et **Commandes** |

![Note — Mode administrateur, souhait du gérant](./Maquette-image/Note%20·%20Mode%20administrateur.png)

---

## 🍛 Côté client

### Carte du jour

Page d'accueil : menu du jour, créneaux de commande et de retrait, plats disponibles ou indisponibles (ces derniers restent visibles mais ne sont pas commandables).

| 💻 Ordinateur | 📱 Mobile |
| :---: | :---: |
| ![Client — Ordinateur](./Maquette-image/Client%20·%20Ordinateur.png) | ![Client — Mobile](./Maquette-image/Client%20·%20Mobile.png) |

### Détail du plat

Fenêtre modale ouverte par **« Voir le plat »** : description complète, allergènes, options (ex. piment) et choix de la quantité.

![Client — Détail du plat](./Maquette-image/Client%20·%20Détail%20du%20plat.png)

### Panier et confirmation

Saisie obligatoire du nom, du prénom et du téléphone, puis récapitulatif de la commande (paiement en espèces au retrait).

| 🛒 Panier | ✅ Confirmation |
| :---: | :---: |
| ![Client — Panier](./Maquette-image/Client%20·%20Panier.png) | ![Client — Confirmation](./Maquette-image/Client%20·%20Confirmation.png) |

### Commandes fermées

Panier affiché hors des créneaux de commande (**9 h–11 h** pour le midi) : le menu reste consultable, mais le bouton **« Valider la commande »** est désactivé.

![Client — Commandes fermées](./Maquette-image/Client%20·%20Commandes%20fermées.png)

---

## 🔐 Côté gérant (mode administrateur)

### Connexion

Accessible via le lien discret **« Espace gérant »** en bas de la carte, avec un simple mot de passe.

![Client — Connexion gérant](./Maquette-image/Client%20·%20Connexion%20gérant.png)

### Carte en mode administrateur

La même carte que celle du client, avec un bandeau et des boutons de gestion en plus. Les clients ne voient jamais ces boutons.

| 💻 Ordinateur | 📱 Mobile |
| :---: | :---: |
| ![Client — Ordinateur — Mode admin](./Maquette-image/Client%20·%20Ordinateur%20·%20Mode%20admin.png) | ![Client — Mobile — Mode admin](./Maquette-image/Client%20·%20Mobile%20·%20Mode%20admin.png) |

### Gestion des repas

Catalogue de toutes les recettes, avec leur disponibilité et un bouton **+ / −** pour les afficher ou les masquer côté client. Formulaire de création d'une recette (nom, prix, description, photo, allergènes, options) et gestion de la liste des allergènes.

| 💻 Ordinateur | 📱 Mobile |
| :---: | :---: |
| ![Mode admin — Ordinateur](./Maquette-image/Mode%20admin%20·%20Ordinateur.png) | ![Mode admin — Mobile](./Maquette-image/Mode%20admin%20·%20Mobile.png) |

### Commandes du jour

Suivi des commandes reçues (numéro, heure, nom, téléphone, plats et options), suppression une par une ou toutes d'un coup.

![Mode admin — Commandes du jour](./Maquette-image/Mode%20admin%20·%20Commandes%20du%20jour.png)

---
