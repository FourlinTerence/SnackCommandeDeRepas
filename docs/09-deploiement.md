# Déploiement

---

## 🌐 Environnement de production

| Élément | Valeur |
| :--- | :--- |
| **Hébergeur** | InfinityFree (offre gratuite) : Apache, PHP 8, MySQL, HTTPS |
| **Adresse** | https://snacktipayet.wuaze.com (sous-domaine gratuit) |
| **Envoi des fichiers** | FTP (FileZilla) : l'hébergeur n'a pas d'intégration Git |
| **Base de données** | MySQL créée dans le panneau InfinityFree, gérée avec phpMyAdmin |
| **Certificat HTTPS** | Fourni automatiquement par InfinityFree pour les sous-domaines gratuits |

Les identifiants (FTP, MySQL, panneau) sont dans l'espace client InfinityFree. **Ils ne doivent jamais être écrits dans le dépôt Git.**

---

## ✅ Avant toute mise en ligne

1. Les tests de régression passent tous en local :

   ```powershell
   C:\xampp\php\php.exe tests\regression.php
   ```

2. Les modifications sont commitées : l'archive de déploiement est fabriquée à partir du dernier commit.

---

## 🚀 Première installation

### 1. Créer le site et la base

1. Dans l'espace client InfinityFree, créer le compte d'hébergement et le domaine.
2. Panneau du compte → **MySQL Databases** : créer une base. Son nom est imposé (`if0_XXXXXXXX_nom`). Noter le nom, l'utilisateur, le mot de passe et le serveur (`sqlXXX.infinityfree.com`).
3. Ouvrir **phpMyAdmin** depuis le panneau, **sélectionner la base** dans la colonne de gauche, onglet **Importer**, choisir `script/SQL/snack_ti_payet.sql`, puis **Exécuter**.
   Le script crée les tables et les données de départ (dont le compte du gérant). Il ne crée pas de base : sur InfinityFree, c'est le panneau qui la crée.

### 2. Préparer les fichiers

Depuis le dossier du projet, fabriquer l'archive des fichiers utiles au site (rien d'autre : ni `docs/`, ni `tests/`, ni `.git/`, ni le script SQL) :

```powershell
git archive --format=zip -o snack-deploiement.zip HEAD .htaccess index.php panier.php confirmation.php gestionRepas.php commandesDuJour.php css images module php script/JS
```

Extraire l'archive dans un dossier de travail, **hors du dépôt**, par exemple `deploiement/` (déjà exclu par `.gitignore`).

> Si une page ou un dossier est ajouté au site, l'ajouter à cette commande.

### 3. Créer le fichier de configuration de production

Dans le dossier extrait, copier `php/BDD/config.exemple.php` en `php/BDD/config.php` et remplir :

```php
define('BDD_HOTE', 'sqlXXX.infinityfree.com');   // « MySQL Hostname » du panneau
define('BDD_NOM', 'if0_XXXXXXXX_nom');           // nom complet de la base
define('BDD_UTILISATEUR', 'if0_XXXXXXXX');
define('BDD_MOT_DE_PASSE', '...');               // mot de passe MySQL du panneau

define('MODE_DEVELOPPEMENT', false);             // OBLIGATOIRE en ligne : erreurs masquées
define('FUSEAU_HORAIRE', 'Indian/Reunion');
define('DECALAGE_HORAIRE_SQL', '+04:00');
define('CRENEAU_SOIR_ACTIF', true);
define('CRENEAU_FORCE', '');                     // toujours vide en ligne
```

`MODE_DEVELOPPEMENT` à `false` masque les erreurs PHP (elles vont dans le journal du serveur) et désactive `CRENEAU_FORCE` et le mode test.

### 4. Activer la redirection HTTPS

Dans le `.htaccess` **du dossier extrait** (pas celui du dépôt), retirer le `#` devant les quatre lignes de la section 4 :

```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteCond %{HTTP:X-Forwarded-Proto} !https
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Ces lignes restent commentées dans le dépôt : XAMPP fonctionne en `http://localhost`.
La condition `X-Forwarded-Proto` évite une boucle de redirection : InfinityFree fait passer les visiteurs par un serveur intermédiaire.

### 5. Envoyer les fichiers par FTP

1. Connecter FileZilla avec les identifiants FTP du panneau (« FTP Details »). Le certificat de `ftpupload.net` peut être accepté.
2. Côté serveur, ouvrir le dossier **du domaine** : `/snacktipayet.wuaze.com/htdocs/`.

   > ⚠️ Un compte InfinityFree peut héberger plusieurs sites. Le dossier `/htdocs` à la racine appartient au **premier** site du compte ; chaque site ajouté ensuite a son propre dossier `/<domaine>/htdocs/`. Vérifier le chemin avant d'envoyer quoi que ce soit.

3. Supprimer la page d'attente d'InfinityFree (`index2.html`).
4. Côté local, **entrer** dans le dossier extrait, tout sélectionner et glisser à droite. Envoyer le **contenu**, pas le dossier lui-même.
5. Vérifier que les deux `.htaccess` sont arrivés (racine et `images/repas/`) : menu **Serveur → Forcer l'affichage des fichiers cachés**.

### 6. Sécuriser le compte du gérant

Le mot de passe provisoire du gérant figure dans le script SQL, donc dans le dépôt Git : **le changer immédiatement**.

1. Ouvrir le site, lien « Espace gérant », se connecter avec le mot de passe provisoire.
2. « Gérer les repas » → carte **« Mot de passe du gérant »** : choisir un mot de passe d'au moins 10 caractères.
3. Se déconnecter et vérifier que l'ancien mot de passe est refusé.

### 7. Vérifier la mise en ligne

| Vérification | Résultat attendu |
| :--- | :--- |
| Ouvrir `http://snacktipayet.wuaze.com` | Redirection vers `https://`, cadenas, carte du jour affichée |
| Ouvrir `/php/BDD/config.php` et `/script/SQL/snack_ti_payet.sql` | Page 404 |
| Code source de la carte (Ctrl+U), chercher `password` | Aucun résultat |
| Pendant un créneau : passer une commande, la voir dans « Commandes du jour », la supprimer | Commande reçue puis supprimée |

Reporter les résultats dans le [cahier de recette](07-cahier-de-recette.md) (cas M-12 à M-17).

---

## 🔄 Mettre à jour le site

1. Lancer les tests de régression, commiter.
2. Fabriquer l'archive (étape 2) et l'extraire.
3. **Ne pas créer de `config.php` dans le dossier extrait** (et supprimer `php/BDD/config.exemple.php`, inutile en ligne) : le `config.php` du serveur ne doit jamais être écrasé.
4. Dans le `.htaccess` extrait, réactiver la redirection HTTPS (étape 4), ou ne pas renvoyer `.htaccess` s'il n'a pas changé.
5. Envoyer par FTP les fichiers modifiés (ou tout le dossier) dans `/snacktipayet.wuaze.com/htdocs/`, en acceptant d'écraser.

**Points d'attention**

- `php/BDD/connexionbdd.php` et `php/Creneau.php` chargent `php/ModeTest.php` : ces trois fichiers doivent être présents ensemble sur le serveur.
- Les photos envoyées par le gérant sont dans `images/repas/` **sur le serveur uniquement** : ne pas supprimer ce dossier lors d'une mise à jour.
- Ne jamais réimporter `snack_ti_payet.sql` sur la base en ligne : il **efface toutes les données** (repas, commandes, mot de passe du gérant). Une modification de structure se fait par une requête `ALTER TABLE` ciblée dans phpMyAdmin, après une sauvegarde (onglet **Exporter**).

---

## 🛠️ Dépannage

| Symptôme | Cause probable | Solution |
| :--- | :--- | :--- |
| « Le service est momentanément indisponible » | Connexion à la base impossible | Vérifier les 4 valeurs `BDD_` de `config.php` (serveur `sqlXXX`, nom complet de la base) |
| Page blanche ou erreur 500 | Erreur PHP (masquée en ligne) | Reproduire en local avec `MODE_DEVELOPPEMENT` à `true` ; vérifier que tous les fichiers sont envoyés (ex. `ModeTest.php`) |
| « Trop de redirections » | Redirection HTTPS en boucle | Vérifier la ligne `X-Forwarded-Proto` du `.htaccess` |
| Le site affiché est un autre site du compte | Fichiers envoyés dans le mauvais `htdocs` | Utiliser `/snacktipayet.wuaze.com/htdocs/` |
| Les commandes ouvrent ou ferment aux mauvaises heures | Fuseau horaire | `FUSEAU_HORAIRE` = `Indian/Reunion`, `DECALAGE_HORAIRE_SQL` = `+04:00` |
| La photo d'un repas n'est pas enregistrée | Fichier trop lourd ou dossier absent | 5 Mo maximum ; vérifier que `images/repas/` existe sur le serveur |
| Chrome affiche « Dangereux » | Site classé par Google Safe Browsing (fréquent sur les sous-domaines gratuits) | Voir la procédure de réexamen dans le [cahier de recette](07-cahier-de-recette.md#-alerte--dangereux--dans-chrome-m-15) ; solution durable : un nom de domaine propre au snack |

---

## 📌 Évolutions conseillées

- **Nom de domaine propre** (environ 10 € par an), branché sur InfinityFree : meilleure confiance des navigateurs et adresse plus simple à communiquer (QR code, réseaux sociaux).
- **Photos libres de droits** ou prises par le gérant pour toutes les fiches repas.
- **Sauvegarde régulière** de la base en ligne (phpMyAdmin → Exporter), par exemple chaque mois.
