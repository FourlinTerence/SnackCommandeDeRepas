# Utilisateurs

---

## 👥 Personas

### 💼 Persona 1 — Jean-Charles

> 💬 *"J'aimerais pouvoir commander facilement les repas pour moi et mes collègues, sans perdre de temps."*

| Critère | Détails |
| :--- | :--- |
| **👤 Qui** | Jean-Charles, 42 ans, travailleur |
| **📍 Contexte** | Souhaite utiliser l'application le matin lorsqu'il travaille. |
| **🎯 Objectif** | Commander et récupérer des repas pour lui et ses collègues rapidement et facilement. |
| **😤 Frustration** | Ne pas pouvoir montrer le menu à ses collègues : lorsqu'il va chercher les repas, il est obligé de les appeler pour savoir ce qu'ils veulent choisir ; s'il commande par téléphone, il doit d'abord demander le menu, retourner voir ses collègues, puis passer la commande, ce qui n'est pas pratique. |
| **💻 Rapport au numérique** | Plutôt à l'aise sur tous les supports. |

---

### 🎓 Persona 2 — Mylène

> 💬 *"J'ai quelques allergies et peu de temps pour commander entre les cours ; il serait pratique de pouvoir commander rapidement tout en sachant ce que je vais manger."*

| Critère | Détails |
| :--- | :--- |
| **👤 Qui** | Mylène, 17 ans, étudiante |
| **📍 Contexte** | Souhaite utiliser l'application le matin au lycée. |
| **🎯 Objectif** | Commander et récupérer son repas rapidement, sans risque de tomber sur un allergène auquel elle est sensible. |
| **😤 Frustration** | Peu de temps pour commander entre les cours et manque d'informations sur ce que contient le repas. |
| **💻 Rapport au numérique** | À l'aise sur tous les supports. |

---

### 🏡 Persona 3 — Kevin

> 💬 *"Ce nouveau système ne m'arrange pas, mais je veux pouvoir continuer à commander mes repas dans mon snack préféré."*

| Critère | Détails |
| :--- | :--- |
| **👤 Qui** | Kevin, 66 ans, retraité |
| **📍 Contexte** | Souhaite utiliser l'application de temps en temps depuis chez lui. |
| **🎯 Objectif** | Habitué à appeler pour commander son repas, il souhaite pouvoir continuer à commander. |
| **😤 Frustration** | Il n'est plus possible d'appeler pour passer commande et il ne veut pas se rendre au snack sans connaître à l'avance les repas disponibles. |
| **💻 Rapport au numérique** | Pas à l'aise avec les appareils ; utilise de temps en temps les réseaux sociaux pour rester en contact avec sa famille, mais sans plus. |


---

## 🧠 Carte d'empathie

| 🧩 Partie | ❓ Question | 💡 Exemple |
| :--- | :--- | :--- |
| **💭 Pense** | Ce que pense l'utilisateur | Commander rapidement un ou plusieurs repas, avec une description précise des choix, sans perte de temps. |
| **👀 Voit** | Ce que voit l'utilisateur | Les menus du jour avec des informations précises, tout en sachant quel plat n'est plus disponible. |
| **🗣️ Dit** | Ce que dit l'utilisateur | *"Je souhaite commander un repas pour ce midi facilement et rapidement."* |
| **⚡ Fait** | Ce que l'utilisateur fait | Se rend sur le site et choisit un repas en avance pour son déjeuner. |

---

## 🛒 Parcours du client

```mermaid
flowchart LR
    A["1. Choisit un repas disponible"] --> B["2. Sélectionne le nombre de repas"]
    B --> C["3. Envoie la commande au panier"]
    C --> D["4. Entre nom, prénom et téléphone"]
    D --> E["5. Valide la commande"]
    E --> F["6. Reçoit la confirmation par notification web"]
    F --> G["7. Récupère son repas à l'heure prévue et paie sur place"]
```

| Étape | Action du client |
| :--- | :--- |
| **1. Choix du repas** | Choisit un repas disponible. |
| **2. Quantité** | Sélectionne le nombre de repas. |
| **3. Panier** | Envoie la commande au panier. |
| **4. Coordonnées** | Dans le panier, entre son nom, son prénom et son numéro de téléphone. |
| **5. Validation** | Valide la commande. |
| **6. Confirmation** | Reçoit la confirmation de la commande par notification web. |
| **7. Retrait & paiement** | Vient récupérer son repas à l'heure prévue et paie sur place. |


---

## 🔍 Benchmark

### 1. [croutygame.com](https://croutygame.com)

| | Points relevés |
| :--- | :--- |
| **✅ Ce que l'on garde** | • Les images sont bien visibles en version mobile.<br>• Le site est visuellement attrayant. |
| **❌ Ce que l'on évite** | • Très peu d'informations sur les plats de la carte.<br>• Aucune information sur la disponibilité. |

---

### 2. [Uber Eats — Les Bons Enfants (Saint-Denis)](https://ubereats.com/store/les-bons-enfants-saint-denis/y122xG8WW7mCd98ihpzQpA?diningMode=DELIVERY&ps=1&sc=SEARCH_SUGGESTION)

| | Points relevés |
| :--- | :--- |
| **✅ Ce que l'on garde** | • Cliquer sur une carte ouvre une fenêtre modale qui affiche une description plus détaillée du plat ainsi que des choix d'options (comme ajouter du piment ou choisir le nombre de plats souhaités). |
| **❌ Ce que l'on évite** | • Quelques informations inutiles, comme le volume de la barquette (d'autant plus qu'elles ont toutes le même volume).<br>• La possibilité d'ajouter des boissons à la commande : le commanditaire souhaite que les clients commandent les boissons sur place lorsqu'ils viennent chercher leur repas. |

