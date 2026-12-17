# Snack Ti Payet · Commande de repas en ligne

Site de commande de repas à emporter pour le snack de M. Payet, à La Réunion.
Les clients consultent la carte du jour et commandent sans créer de compte ; le paiement se fait en espèces au retrait. Le gérant gère ses plats et ses commandes depuis la même page, en mode administrateur.

**Site en ligne :** https://snacktipayet.wuaze.com

---

## Fonctionnalités

**Client**
- Carte du jour (3 à 4 plats) avec photo, prix et plats épuisés visibles mais bloqués
- Fiche détaillée d'un plat : description, allergènes, options (ex. piment), quantité
- Panier multi-repas conservé dans le navigateur
- Commande sans compte (nom, prénom, téléphone) pendant les créneaux **9 h–11 h** et **16 h–19 h**
- Écran de confirmation immédiat

**Gérant** (lien discret « Espace gérant » en bas de la carte)
- Mode administrateur sur la carte elle-même
- Gestion des fiches repas : création, modification, photo, allergènes, options, mise à la carte du jour
- Passage d'un plat en « Indisponible » en un clic
- Commandes du jour mises à jour chaque minute, avec alerte sonore
- Statut « Retirée » / « Non retirée », suppression une par une ou en une fois
- Changement du mot de passe

---

## Technologies

Sans framework ni bibliothèque, pour un hébergement gratuit et une maintenance simple :

| Couche | Choix |
| :--- | :--- |
| Front | HTML5, CSS3 (mobile d'abord), JavaScript natif (`<dialog>`, `localStorage`) |
| Back | PHP 8 (PDO, sessions), classes `Gestion…` et scripts d'action |
| Base de données | MySQL / MariaDB |
| Développement | XAMPP |
| Hébergement | InfinityFree (Apache, PHP, MySQL, HTTPS) |

---

## Structure du projet

```
├── index.php                 Carte du jour (+ mode administrateur)
├── panier.php                Panier et formulaire de commande
├── confirmation.php          Écran de confirmation
├── gestionRepas.php          Gestion des repas (gérant)
├── commandesDuJour.php       Commandes du jour (gérant)
├── .htaccess                 En-têtes de sécurité, fichiers internes bloqués, HTTPS
├── css/style.css
├── images/repas/             Photos des plats (envoyées par le gérant)
├── module/                   Morceaux de page (en-tête, pied de page, barres admin)
├── php/
│   ├── Securite.php          Session, jeton CSRF, contrôle du mode administrateur
│   ├── Creneau.php           Créneaux de commande
│   ├── ModeTest.php          Bascule vers la base de test (tests uniquement)
│   ├── outils.php            Fonctions d'affichage
│   └── BDD/
│       ├── config.exemple.php    Modèle de configuration
│       ├── connexionbdd.php      Classe MaConnexion (PDO)
│       ├── Gestion*.php          Accès aux données (repas, allergènes, commandes, gérant)
│       └── *.php                 Scripts d'action des formulaires (insertion…, maj…, delete…)
├── script/
│   ├── JS/                   Scripts du navigateur (carte, panier, gestion…)
│   └── SQL/snack_ti_payet.sql    Création des tables et données de départ
├── tests/                    Tests de régression automatisés
└── docs/                     Documentation du projet
```

---

## Installation en local

**Prérequis :** XAMPP avec PHP 8 et MySQL / MariaDB.

1. Placer le projet dans `C:\xampp\htdocs\ProjetSnackCommandeDeRepas`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Dans phpMyAdmin (http://localhost/phpmyadmin) : créer la base `snack_ti_payet` (interclassement `utf8mb4_unicode_ci`), la sélectionner, puis importer `script/SQL/snack_ti_payet.sql`.
4. Copier `php/BDD/config.exemple.php` en `php/BDD/config.php`. Les valeurs par défaut conviennent à XAMPP.
5. Ouvrir http://localhost/ProjetSnackCommandeDeRepas/

**Compte gérant de développement :** le mot de passe provisoire est indiqué en commentaire dans `script/SQL/snack_ti_payet.sql`. Il est public (dépôt Git) : il doit être changé dès la première connexion en ligne (« Gérer les repas » → « Mot de passe du gérant »).

### Configuration (`php/BDD/config.php`)

| Constante | Rôle |
| :--- | :--- |
| `BDD_HOTE`, `BDD_NOM`, `BDD_UTILISATEUR`, `BDD_MOT_DE_PASSE` | Connexion à la base |
| `MODE_DEVELOPPEMENT` | `true` en local (erreurs affichées), **`false` en ligne** |
| `FUSEAU_HORAIRE`, `DECALAGE_HORAIRE_SQL` | Heure de La Réunion (`Indian/Reunion`, `+04:00`) |
| `CRENEAU_SOIR_ACTIF` | Active le créneau 16 h–19 h |
| `CRENEAU_FORCE` | En local seulement : `'midi'` ou `'soir'` pour commander à toute heure |

`config.php` contient des identifiants : il est exclu de Git (`.gitignore`) et ne doit jamais être commité.

---

## Tests

68 tests de régression automatisés rejouent tous les cas d'utilisation (CA-01 à CA-18) et les protections de sécurité, sur une base de test séparée (la vraie base n'est jamais modifiée).

```powershell
C:\xampp\php\php.exe tests\regression.php
```

Options : `--filtre=R-19` pour un seul cas, `--garder-base` pour examiner la base de test.
Le détail des cas, les tests manuels et la façon d'ajouter un test sont dans le [cahier de recette](docs/07-cahier-de-recette.md).

**À lancer avant chaque mise en ligne.**

---

## Sécurité

- Requêtes préparées PDO partout ; prix et total recalculés côté serveur
- Échappement de tout texte affiché (`Securite::echapper`)
- Jeton anti-CSRF sur chaque formulaire, actions du gérant réservées à la session administrateur (403 sinon)
- Mot de passe haché (`password_hash`), 5 essais maximum par 15 minutes, déconnexion après 2 h d'inactivité
- Cookies de session `HttpOnly`, `SameSite=Strict`, `Secure` en HTTPS
- Photos vérifiées par leur contenu, renommées au hasard ; aucun script exécutable dans `images/`
- Champ piège anti-robot et limite de 6 commandes par 15 minutes par adresse
- `.htaccess` : en-têtes de sécurité (CSP, anti-iframe…) et fichiers internes inaccessibles (404)
- Commandes de plus de 30 jours effacées automatiquement (RGPD)

---

## Déploiement

Le site est hébergé sur InfinityFree et mis en ligne par FTP. La procédure complète (première installation et mises à jour) est décrite dans [docs/09-deploiement.md](docs/09-deploiement.md).

---

## Documentation

| Document | Contenu |
| :--- | :--- |
| [01 · Cadrage](docs/01-cadrage.md) | QQOQCCP, SWOT, questions au client |
| [02 · Compte rendu](docs/02-compte-rendu.md) | Compte rendu de la réunion avec le client, décisions |
| [03 · Utilisateurs](docs/03-utilisateurs.md) | Personas, carte d'empathie, parcours client, benchmark |
| [04 · Spécifications fonctionnelles](docs/04-specs-fonctionnelles.md) | User stories, critères d'acceptation CA-01 à CA-18, backlog |
| [05 · Spécifications techniques](docs/05-specs-techniques.md) | Architecture, technologies, hébergement |
| [06 · Maquettes](docs/06-maquette.md) | Maquettes Figma |
| [07 · Cahier de recette](docs/07-cahier-de-recette.md) | Cas de recette automatiques et manuels, résultats |
| [08 · Modélisation](docs/08-modelisation.md) | Modèle de données et diagramme de classes |
| [09 · Déploiement](docs/09-deploiement.md) | Mise en ligne et mises à jour sur InfinityFree |
