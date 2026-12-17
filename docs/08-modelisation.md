# Modélisation

---

## 🗄️ Modèle de la base de données

> Base `snack_ti_payet` (MySQL, `utf8mb4`). Le gérant préfère le mot **repas** : il remplace « recette » partout.

```mermaid
erDiagram
    repas ||--o{ option_repas : "propose"
    repas ||--o{ repas_allergene : "contient"
    allergene ||--o{ repas_allergene : "est présent dans"
    commande ||--|{ ligne_commande : "regroupe"
    repas |o--o{ ligne_commande : "est commandé dans"

    repas {
        int ID_Repas PK
        varchar Nom_Repas "60"
        varchar Description "255, facultatif"
        decimal Prix "5,2 en euros"
        varchar Image "chemin de la photo, facultatif"
        boolean Disponible "1 = commandable"
        boolean Affiche_Carte "1 = visible côté client"
        datetime Date_Creation
    }
    option_repas {
        int ID_Option PK
        int ID_Repas FK
        varchar Nom_Option "60, ex. Sans piment"
    }
    allergene {
        int ID_Allergene PK
        varchar Nom_Allergene UK "50"
    }
    repas_allergene {
        int ID_Repas PK, FK
        int ID_Allergene PK, FK
    }
    commande {
        int ID_Commande PK
        varchar Nom_Client "50"
        varchar Prenom_Client "50"
        varchar Telephone "20"
        enum Creneau "midi, soir"
        enum Statut "a_preparer, retiree, non_retiree"
        decimal Total "6,2"
        datetime Date_Commande
    }
    ligne_commande {
        int ID_Ligne PK
        int ID_Commande FK
        int ID_Repas FK "NULL si le repas est supprimé"
        varchar Nom_Repas "copie au moment de la commande"
        decimal Prix_Unitaire "copie au moment de la commande"
        tinyint Quantite
        varchar Option_Choisie "facultatif"
    }
    administrateur {
        int ID_Administrateur PK
        varchar Identifiant UK "50"
        varchar Mot_De_Passe "255, haché"
    }
    tentative_connexion {
        int ID_Tentative PK
        varchar Adresse_IP "45"
        datetime Date_Tentative
    }
    envoi_commande {
        int ID_Envoi PK
        varchar Adresse_IP "45"
        datetime Date_Envoi
    }
```

### Cardinalités

| Association | Cardinalités | Lecture |
| :--- | :--- | :--- |
| **repas — option_repas** | 1,1 — 0,n | Un repas propose 0 ou plusieurs options (ex. « Sans piment ») ; une option appartient à un seul repas. |
| **repas — allergene** *(via `repas_allergene`)* | 0,n — 0,n | Un repas contient 0 ou plusieurs allergènes ; un allergène peut être présent dans plusieurs repas. |
| **commande — ligne_commande** | 1,n — 1,1 | Une commande contient au moins une ligne ; une ligne appartient à une seule commande. |
| **repas — ligne_commande** | 0,1 — 0,n | Un repas peut être commandé dans plusieurs lignes ; une ligne garde la trace du repas, même s'il est supprimé ensuite. |

### Règles de suppression

| Clé étrangère | Règle | Pourquoi |
| :--- | :--- | :--- |
| `option_repas.ID_Repas` | `ON DELETE CASCADE` | Les options n'ont pas de sens sans leur repas. |
| `repas_allergene.ID_Repas` | `ON DELETE CASCADE` | Supprimer un repas retire ses liens avec les allergènes. |
| `repas_allergene.ID_Allergene` | `ON DELETE RESTRICT` | **Un allergène utilisé dans un repas ne peut pas être supprimé** (demandé dans la maquette « Supprimer un allergène »). |
| `ligne_commande.ID_Commande` | `ON DELETE CASCADE` | Supprimer une commande (une par une ou « Tout supprimer ») supprime ses lignes. |
| `ligne_commande.ID_Repas` | `ON DELETE SET NULL` | La commande reste lisible grâce aux copies `Nom_Repas` et `Prix_Unitaire`. |

### Choix de modélisation

| Choix | Explication |
| :--- | :--- |
| **Pas de table client** | Pas de compte client (décision du compte rendu) : nom, prénom et téléphone sont stockés directement dans `commande`. |
| **`Disponible` et `Affiche_Carte` séparés** | `Affiche_Carte` : le repas fait partie de la carte du jour (3 en semaine, 4 le vendredi). `Disponible` : il reste du stock. Un repas affiché mais indisponible reste visible et bloqué (CA-02). |
| **Copie du nom et du prix dans `ligne_commande`** | Si le gérant change un prix dans la journée, les commandes déjà passées gardent le bon montant. |
| **`Creneau` et `Statut` en `ENUM`** | Peu de valeurs possibles, qui ne changent pas : plus simple qu'une table à part. |
| **Table `administrateur`** | Un seul gérant aujourd'hui, mais le mot de passe haché (`password_hash`) n'est pas écrit dans le code. |
| **Table `tentative_connexion`** | Compte les mots de passe faux par adresse IP pour bloquer les tentatives répétées (CA-16). |
| **Table `envoi_commande`** | Compte les commandes envoyées par adresse IP (6 en 15 minutes au maximum) contre les fausses commandes en série. Lignes effacées après un jour. |
| **Commandes de plus de 30 jours supprimées** | Données personnelles gardées le moins longtemps possible (compte rendu, « Données des clients »). Index sur `Date_Commande`. |

---

## 🧩 Diagramme de classes (UML)

> Même organisation que BlogCookery_Island : une classe `MaConnexion`, des scripts d'action dans `php/BDD/`. Les requêtes sont réparties par sujet dans des classes `Gestion…` qui **utilisent** la même connexion, au lieu d'une seule grande classe.

```mermaid
classDiagram
    direction LR

    class MaConnexion {
        -PDO connexionPDO
        +__construct()
        +getPDO() PDO
    }

    class GestionRepas {
        -PDO connexionPDO
        +__construct(MaConnexion connexion)
        +selectRepasCarte() array
        +selectTousLesRepas() array
        +selectRepas_ID(int idRepas) array
        +selectOptions_Repas(int idRepas) array
        +selectAllergenes_Repas(int idRepas) array
        +insertionRepas(string nom, string description, float prix, string image, array allergenes, array options) int
        +maj_Repas(int idRepas, string nom, string description, float prix, string image, array allergenes, array options) bool
        +maj_Disponibilite(int idRepas, bool disponible) bool
        +maj_AfficheCarte(int idRepas, bool affiche) bool
        +deleteRepas(int idRepas) bool
    }

    class GestionAllergenes {
        -PDO connexionPDO
        +__construct(MaConnexion connexion)
        +selectAllergenes() array
        +insertionAllergene(string nom) bool
        +allergeneUtilise(int idAllergene) bool
        +deleteAllergene(int idAllergene) bool
    }

    class GestionCommandes {
        -PDO connexionPDO
        +__construct(MaConnexion connexion)
        +insertionCommande(string nom, string prenom, string telephone, string creneau, array lignes) int
        +selectCommandesDuJour() array
        +selectLignes_Commande(int idCommande) array
        +maj_Statut(int idCommande, string statut) bool
        +deleteCommande(int idCommande) bool
        +deleteToutesLesCommandes() bool
        +deleteCommandesAnciennes(int jours) int
        +insertionEnvoi(string adresseIP) void
        +compterEnvois(string adresseIP, int minutes) int
    }

    class GestionAdministrateur {
        -PDO connexionPDO
        +__construct(MaConnexion connexion)
        +verifierConnexion(string identifiant, string motDePasse) bool
        +maj_MotDePasse(int idAdmin, string motDePasse) bool
        +insertionTentative(string adresseIP) bool
        +compterTentatives(string adresseIP, int minutes) int
        +deleteTentatives(string adresseIP) bool
    }

    class Securite {
        <<utilitaire>>
        +demarrerSession()$ void
        +genererJeton()$ string
        +verifierJeton(string jeton)$ bool
        +estAdmin()$ bool
        +exigerAdmin()$ void
        +echapper(string texte)$ string
    }

    class Creneau {
        <<utilitaire>>
        +string MIDI_DEBUT$
        +string MIDI_FIN$
        +string SOIR_DEBUT$
        +string SOIR_FIN$
        +creneauActuel()$ string
        +estOuvert()$ bool
        +texteHoraires()$ string
    }

    class ModeTest {
        <<utilitaire>>
        +actif()$ bool
        +nomBase()$ string
        +creneauImpose()$ string
    }

    GestionRepas --> MaConnexion : utilise
    GestionAllergenes --> MaConnexion : utilise
    GestionCommandes --> MaConnexion : utilise
    GestionAdministrateur --> MaConnexion : utilise
    GestionCommandes ..> Creneau : vérifie le créneau
    GestionCommandes ..> GestionRepas : vérifie la disponibilité
    MaConnexion ..> ModeTest : base de test
    Creneau ..> ModeTest : créneau imposé
```

### Rôle de chaque classe

| Classe | Fichier | Rôle |
| :--- | :--- | :--- |
| **MaConnexion** | `php/BDD/connexionbdd.php` | Ouvre **une seule** connexion PDO par page (`ERRMODE_EXCEPTION`, `utf8mb4`). Les identifiants sont lus dans `php/BDD/config.php`, seul fichier à changer entre XAMPP et InfinityFree. |
| **GestionRepas** | `php/BDD/GestionRepas.php` | Carte du jour, catalogue des repas, options, allergènes d'un repas, disponibilité et affichage sur la carte. |
| **GestionAllergenes** | `php/BDD/GestionAllergenes.php` | Liste des allergènes ; refuse la suppression d'un allergène utilisé. |
| **GestionCommandes** | `php/BDD/GestionCommandes.php` | Enregistre une commande et ses lignes **dans une transaction**, après avoir vérifié le créneau et la disponibilité de chaque repas. Liste, statut et suppression des commandes. |
| **GestionAdministrateur** | `php/BDD/GestionAdministrateur.php` | Connexion du gérant (`password_verify`) et limitation des mots de passe faux. |
| **Securite** | `php/Securite.php` | Méthodes statiques : session sécurisée, jeton CSRF, contrôle du mode administrateur (`exigerAdmin()` renvoie une erreur 403), `htmlspecialchars`. |
| **Creneau** | `php/Creneau.php` | Méthodes statiques : horaires de commande (9 h–11 h, 16 h–19 h) et texte affiché quand les commandes sont fermées. |
| **ModeTest** | `php/ModeTest.php` | Méthodes statiques utilisées **seulement par les tests de régression** (`tests/regression.php`) : avec le bon jeton secret et en local uniquement, le site lit la base `snack_ti_payet_test` et le créneau imposé par le test. Sans effet en ligne. Voir [07-cahier-de-recette.md](07-cahier-de-recette.md). |

### Hors du diagramme

- **Le panier** est géré côté navigateur en JavaScript pur (`localStorage`). Il n'est envoyé au serveur qu'à la validation de la commande : le serveur recalcule alors les prix et le total, sans faire confiance au navigateur.
- **Les scripts d'action** (`php/BDD/insertionCommande.php`, `majDisponibilite.php`, `deleteCommande.php`, …) gardent ton style : un fichier par formulaire, qui appelle une méthode puis redirige avec `header("Location: ...")` et `exit`. Ceux du gérant commencent par `Securite::exigerAdmin()` et `Securite::verifierJeton()`.
