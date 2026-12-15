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

    subgraph FRONT ["2. Frontend Web Responsive"]
        UI_CLIENT["🍽️ Espace Client : carte du jour, modale plat, panier, confirmation écran"]
        UI_ADMIN["⚙️ Espace Gérant : gestion fiches, disponibilités, commandes du jour"]
    end

    subgraph BACK ["3. Backend / API Métier"]
        AUTH["🔐 Authentification Gérant"]
        API_MENU["📋 Service Carte & Disponibilités"]
        API_CMD["🛒 Service Commandes & Créneaux (9h-11h / 16h-19h)"]
    end

    subgraph DATA ["4. Données & Médias"]
        DB[("🗄️ Base de données : plats, options, allergènes, commandes")]
        IMG["🖼️ Stockage des photos des plats"]
    end

    CLIENT --> QR
    CLIENT --> RS
    QR -->|HTTPS| UI_CLIENT
    RS -->|HTTPS| UI_CLIENT
    GERANT -->|HTTPS| UI_ADMIN

    UI_CLIENT -->|Lecture carte et disponibilités| API_MENU
    UI_CLIENT -->|Enregistrement commande| API_CMD

    UI_ADMIN -->|Connexion| AUTH
    UI_ADMIN -->|CRUD fiches et statut disponible| API_MENU
    UI_ADMIN -->|Suivi, statut retrait et suppression| API_CMD

    AUTH -.->|Sécurise les écritures| API_MENU
    AUTH -.->|Sécurise la lecture et suppression| API_CMD

    API_MENU --> DB
    API_MENU --> IMG
    API_CMD --> DB
```

---

## 🧩 Détail des briques d'architecture

| Couche | Composant | Rôle principal | Contraintes prises en compte |
| :--- | :--- | :--- | :--- |
| **1. Points d'accès** | QR Code & Réseaux sociaux | Point d'entrée direct vers l'application web sans installation. | Aucun compte client requis ; compatible tout navigateur mobile et PC. |
| **2. Frontend** | Espace Client & Espace Gérant | Interface légère *mobile-first* : consultation, modale plat, panier, écran de confirmation et interface d'administration. | Optimisée pour un chargement rapide lors du pic avant 12 h (images compressées). |
| **3. Backend / API** | Services Carte, Commandes & Auth | Contrôle des créneaux horaires (`9 h–11 h` / `16 h–19 h`), gestion des plats disponibles, enregistrement des commandes et protection de l'accès gérant. | Zéro paiement en ligne ; accès gérant sécurisé (création/édition des fiches, lecture et suppression des commandes). |
| **4. Données & Médias** | Base de données & Stockage photos | Stockage des fiches repas réutilisables (nom, prix, description, allergènes, options, disponibilité), des photos et des commandes du jour. | Hébergement gratuit ou à coût nul/minimal pour respecter le budget unique de **400 €** sans abonnement. |
