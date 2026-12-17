# Tests de régression

---

## 🎯 À quoi ça sert ?

Un **test de régression** vérifie qu'une modification n'a rien cassé de ce qui marchait déjà.
Le script `tests/regression.php` rejoue automatiquement **tous les cas d'utilisation** du site (CA-01 à CA-18 de [04-specs-fonctionnelles.md](04-specs-fonctionnelles.md)) et les protections de sécurité, comme le ferait une personne avec un navigateur :

- il ouvre les pages et envoie les formulaires (commande, connexion du gérant, gestion des repas…) ;
- il vérifie les pages reçues **et** le contenu de la base de données ;
- il affiche ✔ ou ✘ pour chaque test, puis un bilan.

**À lancer avant chaque mise en ligne**, et après chaque nouvelle fonctionnalité.

---

## ▶️ Lancer les tests

1. Dans XAMPP, démarrez **Apache** et **MySQL**.
2. Dans un terminal ouvert dans le dossier du projet :

```powershell
C:\xampp\php\php.exe tests\regression.php
```

Résultat attendu (environ 30 secondes) :

```
TOUT EST BON · 67 réussi(s), 0 en échec sur 67
```

Si un test échoue, il est affiché en rouge avec la raison, par exemple :

```
✘ CA-06 · Une commande valide est enregistrée
    Total (2 × 11 € + 9 €) (attendu : '31.00', obtenu : '20.00')
```

### Options

| Option | Effet |
| :--- | :--- |
| `--filtre=CA-06` | Lance seulement les tests dont le nom ou la rubrique contient « CA-06 » (ou « Sécurité », « Photo »…). |
| `--url=http://localhost/MonDossier/` | Adresse du site en local, si le dossier n'a pas le nom habituel. |
| `--garder-base` | Garde la base de test à la fin, pour l'examiner dans phpMyAdmin. |

Le script renvoie le code de sortie `0` si tout est bon, `1` s'il y a un échec et `2` s'il n'a pas pu démarrer (Apache ou MySQL arrêté…). Il peut donc servir plus tard dans une intégration continue.

---

## 🛡️ Vos données ne sont jamais touchées

- Les tests utilisent une **base à part**, `snack_ti_payet_test`, créée à partir de `script/SQL/snack_ti_payet.sql`, **remise à zéro avant chaque test** puis supprimée à la fin.
- Comment le site sait qu'il est testé : le script écrit un jeton aléatoire dans `tests/.jeton-test` et l'envoie dans l'en-tête `X-Test-Regression` de chaque requête. La classe `ModeTest` (`php/ModeTest.php`) compare les deux ; si c'est le bon jeton, le site lit la base de test et accepte le créneau imposé par le test (`X-Test-Creneau` : `midi`, `soir` ou `ferme`). On peut donc tester « commandes ouvertes » et « commandes fermées » à n'importe quelle heure.
- **En ligne, ce mode n'existe pas** : il exige `MODE_DEVELOPPEMENT` à `true`, et le dossier `tests/` n'est pas envoyé sur le serveur (il est de toute façon bloqué par le `.htaccess`).
- Les photos envoyées pendant les tests sont effacées à la fin ; les photos du projet sont sauvegardées au début et remises si besoin.
- Le jeton du mode test est effacé à la fin (`tests/.jeton-test` est aussi dans `.gitignore`).

---

## ✅ Ce qui est testé (67 tests)

| Rubrique | Exemples de vérifications |
| :--- | :--- |
| **Qualité du code** | Aucune erreur de syntaxe dans les fichiers PHP et JavaScript. |
| **Mode test** | Le site utilise bien la base de test, et **seulement** avec le jeton. |
| **Sécurité** | Fichiers internes en 404 (config, SQL, classes, docs, tests, .git), en-têtes de sécurité, cookie de session protégé, identifiant de session imposé refusé, nom de plat avec du HTML affiché sans être exécuté (XSS). |
| **CA-01 à CA-04 · Carte** | Plats du jour avec nom, prix et photo ; plats retirés absents ; plat épuisé affiché mais bloqué ; données de la fenêtre de détail (description, allergènes, options) ; pas de boisson ; aucun bouton de gestion pour un client. |
| **CA-05 à CA-10 · Commande** | Commande valide enregistrée (total recalculé par le serveur, prix du navigateur ignoré) ; créneau du soir ; écran de confirmation ; champs vides ou invalides refusés ; panier vide, illisible ou quantités hors limites refusés ; commande hors créneau refusée ; plat épuisé, retiré ou option inconnue : **rien** n'est enregistré ; jeton CSRF, champ piège anti-robot, limite de 6 commandes en 15 minutes ; effacement des commandes de plus de 30 jours (RGPD). |
| **CA-15 à CA-18 · Connexion** | Fenêtre « Espace gérant » ; bon mot de passe → mode administrateur (nouvel identifiant de session) ; mauvais mot de passe refusé et compté ; blocage après 5 erreurs ; déconnexion ; déconnexion par lien piégé refusée. |
| **CA-17 · Accès refusés** | Chaque action du gérant répond 403 sans connexion **et** sans le bon jeton, sans rien changer dans la base ; pages du gérant redirigées vers la connexion. |
| **CA-11 · Fiches repas** | Création (options sans doublon, allergènes), mise à la carte avec « + », retrait, modification visible tout de suite sur la carte, saisies invalides, photo enregistrée puis effacée avec le repas, faux fichiers image refusés, commandes passées conservées après suppression d'un repas. |
| **CA-12 · Disponibilité** | Plat passé indisponible → bloqué à la commande ; remis disponible ; valeurs invalides refusées. |
| **Allergènes** | Ajout, doublon et nom vide refusés, suppression refusée si l'allergène est utilisé. |
| **CA-13 et CA-14 · Commandes du jour** | Affichage (client, téléphone cliquable, plats, total) ; compteur JSON qui déclenche l'alerte ; commandes de la veille cachées ; statuts « Retirée » / « Non retirée » ; suppression une par une puis « Tout supprimer ». |
| **Mot de passe du gérant** | Changement refusé (mot de passe actuel faux, trop court, trop long, confirmation différente, identique) ; changement réussi : l'ancien ne marche plus, le nouveau oui. |

Ce qui **n'est pas** testé par ce script : l'affichage visuel (mise en page, mobile) et le JavaScript qui tourne dans le navigateur (fenêtre de détail, panier en `localStorage`). Ces parties se vérifient à la main dans le navigateur.

---

## ➕ Ajouter un test (nouvelle fonctionnalité)

Les tests sont dans `tests/regression.php`, rangés par rubrique. Pour en ajouter un, copiez un bloc existant dans la bonne rubrique :

```php
test("CA-12 · Un plat remis disponible peut être commandé", function () {
    $gerant = gerantConnecte();
    actionGerant($gerant, 'majDisponibilite.php', ['idRepas' => 3, 'disponible' => '1', 'retour' => 'gestion']);

    $reponse = commander(client(), [[3, 'Avec piment', 1]]);
    verifierRedirection('confirmation.php', $reponse);
    verifierEgal(3, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Une commande en plus");
});
```

Chaque test **repart d'une base neuve** (les données de `script/SQL/snack_ti_payet.sql`) : l'ordre des tests n'a pas d'importance.

### Les outils disponibles (`tests/outilsTests.php`)

| Outil | Rôle |
| :--- | :--- |
| `client()` / `client('ferme')` | Un navigateur de client, commandes ouvertes (midi) ou fermées (`'soir'`, `'ferme'`). |
| `gerantConnecte()` | Un navigateur déjà connecté en mode administrateur. |
| `$navigateur->get('index.php')` | Ouvre une page ; renvoie une `Reponse` (`statut`, `corps`, `entetes`…). |
| `$navigateur->post('php/BDD/...', [...])` | Envoie un formulaire. `->suivre($reponse)` suit la redirection. |
| `commander($client, [[idRepas, option, quantité], ...], [champs à remplacer])` | Passe une commande comme `panier.php`. |
| `actionGerant($gerant, 'script.php', [...], 'page du jeton')` | Envoie une action du gérant avec le bon jeton anti-CSRF. |
| `jetonDe($page)` / `donneesCarte($index)` | Lit le jeton d'une page / les données de la fenêtre de détail. |
| `BaseTest::valeur(...)`, `::lignes(...)`, `::executer(...)` | Lit ou modifie la base de test. |
| `verifier`, `verifierEgal`, `verifierStatut`, `verifierContient`, `verifierNeContientPas`, `verifierRedirection` | Les vérifications : la première qui échoue arrête le test et affiche son message. |
| `fichierPng()` / `fichierTexte(...)` | Fichiers pour tester l'envoi de photo. |

### Si un test échoue après une modification

1. Lisez le message : il dit ce qui était attendu et ce qui a été obtenu.
2. Relancez seulement ce test avec `--filtre=...` pendant la correction.
3. Si c'est le comportement voulu qui a changé (nouvelle règle validée par le gérant), mettez le test à jour **en même temps** que le code.
