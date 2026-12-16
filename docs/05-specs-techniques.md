# Spécifications techniques

---

## 🏗️ Schéma d'architecture

```mermaid
flowchart TB
    subgraph ACCES ["1. Utilisateurs & Points d'accès"]
        CLIENT["👤 Client (Mobile ou PC)"]
        QR["📱 QR Code (Comptoir / Vitrine)"]
        RS["📣 Lien Facebook / Instagram"]
        GERANT["👨‍🍳 Gérant — M. Payet (Mobile ou PC)"]
    end

    subgraph SERVER ["Hébergement InfinityFree (Serveur Apache / PHP / MySQL)"]
        subgraph FRONT ["2. Frontend Web Pur (HTML5 / CSS3 / Vanilla JS)"]
            UI_CLIENT["🍽️ Espace Client : carte du jour, modale native, panier, confirmation écran"]
            UI_ADMIN["⚙️ Mode administrateur : même page + boutons de gestion (fiches, disponibilités, commandes du jour)"]
        end

        subgraph BACK ["3. Backend PHP Pur (PDO & Sessions)"]
            AUTH["🔐 Authentification Gérant (session PHP)"]
            API_MENU["📋 Gestion Carte & Disponibilités (PHP)"]
            API_CMD["🛒 Gestion Commandes & Créneaux 9h-11h / 16h-19h (PHP)"]
        end

        subgraph DATA ["4. Persistance & Médias"]
            DB[("🗄️ Base de données MySQL : plats, options, allergènes, commandes")]
            IMG["🖼️ Dossier images serveur : photos compressées des plats"]
        end
    end

    CLIENT --> QR
    CLIENT --> RS
    QR -->|HTTPS| UI_CLIENT
    RS -->|HTTPS| UI_CLIENT
    GERANT -->|HTTPS| UI_CLIENT

    UI_CLIENT -->|Chargement carte et disponibilités| API_MENU
    UI_CLIENT -->|Enregistrement commande| API_CMD

    UI_CLIENT -->|Connexion gérant depuis la page| AUTH
    AUTH -.->|Session valide : boutons de gestion affichés| UI_ADMIN
    UI_ADMIN -->|CRUD fiches et statut disponible| API_MENU
    UI_ADMIN -->|Suivi, statut retrait et suppression| API_CMD

    AUTH -.->|Protège les écritures| API_MENU
    AUTH -.->|Protège la lecture et suppression| API_CMD

    API_MENU --> DB
    API_MENU --> IMG
    API_CMD --> DB
```

---

## 🔐 Mode administrateur sur la page client

Le gérant n'a pas d'interface séparée : il se connecte **depuis la page client**, qui se recharge avec des boutons de gestion en plus.

| Élément | Fonctionnement |
| :--- | :--- |
| **Accès à la connexion** | Lien discret « Espace gérant » en bas de la page client, qui ouvre une `<dialog>` avec un champ mot de passe. |
| **Connexion** | Formulaire `POST` vers PHP : `password_verify()` sur le mot de passe haché (`password_hash`), puis `session_regenerate_id(true)` et `$_SESSION['admin'] = true`. |
| **Affichage des boutons** | Rendu **côté serveur** : PHP n'ajoute le bandeau « Mode administrateur » et les boutons (modifier, disponible / indisponible, ajouter un plat, commandes du jour, se déconnecter) que si la session est valide. Ils ne sont jamais simplement cachés en CSS ou en JS. |
| **Protection des actions** | Chaque script d'écriture (fiches, disponibilités, commandes) vérifie la session **et** un jeton CSRF. Une requête sans session valide est refusée (`403`), même si quelqu'un recrée les boutons à la main. |
| **Session** | Cookie `HttpOnly`, `Secure`, `SameSite=Strict` ; expiration après une période d'inactivité ; bouton « Se déconnecter » qui détruit la session. |
| **Tentatives** | Après plusieurs mots de passe faux, les tentatives sont bloquées quelques minutes (compteur en base). |

---

## 🌐 Serveur et hébergement

| Environnement | Solution | Détails et justification |
| :--- | :--- | :--- |
| **Production** | **InfinityFree** | Hébergement mutualisé **gratuit** (Apache, PHP, MySQL, certificat SSL HTTPS gratuit). Répond à la contrainte budgétaire du client (**400 € en une seule fois, aucun frais d'hébergement récurrent**). |
| **Développement local** | **XAMPP** *(Apache + PHP + MySQL / phpMyAdmin)* | Environnement local complet permettant de développer et tester l'application avant le déploiement sur InfinityFree. |

---

## 🛠️ Technologies utilisées (sans framework ni bibliothèque)

| Catégorie | Technologie | Rôle dans le projet |
| :--- | :--- | :--- |
| **Structure** | **HTML5 pur** | Pages sémantiques et balise native `<dialog>` pour la fenêtre modale de détail d'un plat (aucune bibliothèque CSS/JS requise). |
| **Mise en page & Icônes** | **CSS3 pur & SVG natifs** | Design *mobile-first* léger (Flexbox / CSS Grid) et icônes SVG intégrées directement pour éviter le chargement de polices d'icônes externes. |
| **Interactivité Frontend** | **JavaScript pur (Vanilla JS)** | Gestion du panier côté client (`localStorage`), calcul du total, ouverture de `<dialog>`, validation des champs et rafraîchissement léger côté gérant. |
| **Langage Backend** | **PHP pur** *(PDO & Sessions)* | Logique métier côté serveur sans framework : contrôle des créneaux horaires (`9 h–11 h` / `16 h–19 h`), enregistrement des commandes, upload/compression des photos, authentification du gérant (`password_hash`) et requêtes SQL préparées via **PDO**. |
| **Base de données** | **MySQL** *(via phpMyAdmin)* | Stockage structuré des plats, options, allergènes, disponibilités et commandes. |
| **Accès & Partage** | **QR Code statique** | QR code imprimé (comptoir / vitrine) pointant vers l'URL du site (généré en amont, aucune librairie embarquée sur le site). |
| **Versioning** | **Git & GitHub** | Suivi des versions du code et de la documentation du projet. |

---

## 🧩 Détail des briques d'architecture

| Couche | Composant | Rôle principal | Contraintes prises en compte |
| :--- | :--- | :--- | :--- |
| **1. Points d'accès** | QR Code & Réseaux sociaux | Point d'entrée direct vers l'application web sans installation. | Aucun compte client requis ; compatible tout navigateur mobile et PC. |
| **2. Frontend pur** | Page client & mode administrateur | Interface ultra-légère *mobile-first* sans framework : consultation, modale `<dialog>`, panier, écran de confirmation ; après connexion du gérant, la même page affiche les boutons de gestion. | Temps de chargement minimal lors du pic avant 12 h (zéro dépendance externe, images légères). |
| **3. Backend PHP pur** | Carte, Commandes & Auth | Contrôle des créneaux horaires (`9 h–11 h` / `16 h–19 h`), gestion des plats disponibles, enregistrement des commandes et protection de l'accès gérant. | Zéro paiement en ligne ; sécurité native PHP (`PDO`, sessions, `htmlspecialchars`, jeton CSRF). |
| **4. Données & Médias** | MySQL & Dossier images | Stockage des fiches repas réutilisables (nom, prix, description, allergènes, options, disponibilité), des photos et des commandes du jour. | Hébergement gratuit sur **InfinityFree** respectant le budget unique de **400 €** sans abonnement. |
