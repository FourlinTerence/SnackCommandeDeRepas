# Cahier de recette

---

## 🎯 Objectif

La **recette** vérifie que le site fait bien ce qui a été demandé dans les critères d'acceptation **CA-01 à CA-18** ([04-specs-fonctionnelles.md](04-specs-fonctionnelles.md)), et qu'une modification ne casse rien de ce qui marchait déjà (**test de régression**).

Chaque ligne des tableaux ci-dessous est un **cas de recette** : un scénario, le résultat attendu et le résultat obtenu.

| Type | Numéros | Comment il est vérifié |
| :--- | :--- | :--- |
| **🤖 Automatique** | **R-01 à R-68** | Par le script `tests/regression.php`, en une commande (environ 30 secondes). Le numéro affiché dans le terminal est celui du tableau. |
| **🖐️ Manuel** | **M-01 à M-17** | À la main dans le navigateur : affichage, JavaScript du navigateur (fenêtre de détail, panier), son, site en ligne. Le script ne peut pas les vérifier. |

**À refaire avant chaque mise en ligne**, et après chaque nouvelle fonctionnalité.

---

## 🧪 Environnement de recette

| Élément | Valeur |
| :--- | :--- |
| **Serveur local** | XAMPP : Apache, PHP 8.4, MariaDB 10.4 |
| **Base utilisée par les tests automatiques** | `snack_ti_payet_test`, recréée avant **chaque** test à partir de `script/SQL/snack_ti_payet.sql`, puis supprimée (la vraie base n'est jamais touchée) |
| **Navigateur (tests manuels)** | Navigateur récent, ordinateur et mobile (largeur 375 px) |
| **Site en ligne** | https://snacktipayet.wuaze.com (InfinityFree) |

**Légende des résultats :** ✅ Conforme · ❌ Non conforme · ⬜ À faire

---

## 🤖 Tableau de recette · Tests automatiques

> **Dernière exécution : 17/12/2026 · 68 / 68 conformes** (`C:\xampp\php\php.exe tests\regression.php`)

### Qualité du code et mode test

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-01** | Qualité | Contrôle de syntaxe de tous les fichiers PHP | Aucune erreur de syntaxe | ✅ Conforme |
| **R-02** | Qualité | Contrôle de syntaxe des fichiers JavaScript (Node.js) | Aucune erreur de syntaxe (test ignoré si Node.js n'est pas installé) | ✅ Conforme |
| **R-03** | Mode test | Un plat ajouté dans la base de test est cherché sur la carte | Le plat apparaît : le site lit bien la base de test | ✅ Conforme |
| **R-04** | Mode test | Même page demandée **sans** le jeton du mode test | Le plat n'apparaît pas : sans jeton, le site garde la vraie base | ✅ Conforme |

### Sécurité

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-05** | Sécurité | Ouvrir dans le navigateur `config.php`, les classes, le script SQL, `docs/`, `tests/`, `.git/config`… | Page introuvable (404) pour chacun | ✅ Conforme |
| **R-06** | Sécurité | Ouvrir le dossier `images/repas/` | Accès refusé (403) : pas de liste des fichiers | ✅ Conforme |
| **R-07** | Sécurité | Lire les en-têtes de la page d'accueil | `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, politique CSP présents ; version de PHP cachée | ✅ Conforme |
| **R-08** | Sécurité | Lire le cookie de session | Cookie `HttpOnly` et `SameSite=Strict` | ✅ Conforme |
| **R-09** | Sécurité | Envoyer un identifiant de session inventé | Le site le remplace par un nouvel identifiant | ✅ Conforme |
| **R-10** | Sécurité (XSS) | Plat dont le nom contient `<script>` et la description `<img onerror>` | Texte affiché tel quel, jamais exécuté | ✅ Conforme |
| **R-68** | Sécurité (hameçonnage) | Chercher un champ mot de passe sur la carte et le panier vus par un client | Aucun champ mot de passe ni formulaire de connexion (sinon Google Safe Browsing peut classer le site « Dangereux ») ; le formulaire n'apparaît qu'avec le lien « Espace gérant » | ✅ Conforme |

### CA-01 à CA-04 · Carte du jour

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-11** | CA-01 | Le client ouvre la carte du jour | Les 3 plats de la carte s'affichent avec nom, prix (« 11,00 € ») et photo | ✅ Conforme |
| **R-12** | CA-01 | Repas retirés de la carte par le gérant | Ils ne s'affichent pas | ✅ Conforme |
| **R-13** | CA-01 | Aucun repas à la carte | Message « Pas de repas à la carte » | ✅ Conforme |
| **R-14** | CA-02 | Un plat est marqué « Indisponible » | Il reste affiché avec « Indisponible », bouton « Épuisé » désactivé, impossible à ouvrir | ✅ Conforme |
| **R-15** | CA-03 | Données envoyées à la fenêtre de détail | Nom, prix, description, allergènes (« Crustacés ») et options (« Avec piment », « Sans piment ») | ✅ Conforme |
| **R-16** | CA-04 | Options de tous les plats | Aucune boisson proposée ; mention « Boissons en vente sur place » | ✅ Conforme |
| **R-17** | CA-17 | Un client consulte la carte | Aucun bouton de gestion, seulement le lien « Espace gérant » | ✅ Conforme |

### CA-05 à CA-10 · Panier et commande

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-18** | CA-05 | Le client ouvre la page panier | Formulaire (nom, prénom, téléphone), bouton « Valider », rappel « espèces uniquement » | ✅ Conforme |
| **R-19** | CA-06 | Commande valide : 2 cari camarons + 1 rougail saucisse | Commande enregistrée sans compte : client, téléphone, créneau midi, statut « à préparer », total **31,00 €**, 2 lignes | ✅ Conforme |
| **R-20** | CA-06 | Commande pendant le créneau du soir | Créneau « soir » enregistré | ✅ Conforme |
| **R-21** | CA-06 | Téléphone au format +262 ou +33 | Numéro accepté | ✅ Conforme |
| **R-22** | CA-06 | Le navigateur envoie un faux prix (0,01 €) | Prix ignoré : total recalculé avec le prix de la base (11,00 €) | ✅ Conforme |
| **R-23** | CA-09 | Après une commande validée | Écran « Commande enregistrée » avec numéro, plats, option et total ; le panier sera vidé | ✅ Conforme |
| **R-24** | CA-09 | Ouvrir la confirmation sans avoir commandé | Retour à la carte | ✅ Conforme |
| **R-25** | CA-09 | La commande a été supprimée par le gérant entre-temps | Retour à la carte | ✅ Conforme |
| **R-26** | CA-07 | Nom, prénom et téléphone vides | Commande bloquée, un message par champ, rien d'enregistré | ✅ Conforme |
| **R-27** | CA-07 | Nom avec chiffres (« R2D2 »), téléphone « 12345 » | Messages d'erreur, valeur saisie gardée, rien d'enregistré | ✅ Conforme |
| **R-28** | CA-07 | Panier vide, illisible, quantité 0 ou 21, plus de 30 lignes, repas inexistant | Commande refusée dans chaque cas | ✅ Conforme |
| **R-29** | CA-08 | Commande hors créneau | Bouton « Valider » absent, horaires affichés, commande refusée si envoyée quand même | ✅ Conforme |
| **R-30** | CA-08 | Carte à midi, le soir et hors créneau | « Ouvertes jusqu'à 11 h », « jusqu'à 19 h », « Commandes fermées » | ✅ Conforme |
| **R-31** | CA-10 | Un plat du panier vient de passer « Indisponible » | Message « vient d'être épuisé » ; **rien** n'est enregistré, même le plat disponible | ✅ Conforme |
| **R-32** | CA-10 | Plat retiré de la carte ou option qui n'existe plus | Commande bloquée avec un message | ✅ Conforme |
| **R-33** | Sécurité (CSRF) | Commande envoyée sans le jeton du formulaire | Refusée : « La page a expiré » | ✅ Conforme |
| **R-34** | Sécurité (robots) | Le champ piège invisible est rempli | Commande refusée | ✅ Conforme |
| **R-35** | Sécurité (abus) | 7 commandes en moins de 15 minutes depuis la même adresse | Les 6 premières passent, la 7e est refusée | ✅ Conforme |
| **R-36** | RGPD | Une nouvelle commande arrive alors qu'une commande a plus de 30 jours | L'ancienne commande et ses lignes sont effacées | ✅ Conforme |

### CA-15 à CA-18 · Connexion du gérant

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-37** | CA-15 | Le gérant touche « Espace gérant » | La carte se recharge avec la fenêtre de connexion ouverte (elle n'existe pas sur la carte normale, voir R-68) | ✅ Conforme |
| **R-38** | CA-15 | Bon mot de passe | Même page en mode administrateur (bandeau, boutons, « Commandes du jour (2) »), nouvel identifiant de session | ✅ Conforme |
| **R-39** | CA-16 | Mauvais mot de passe (dont `' OR '1'='1`) | Refusé avec « Mot de passe incorrect », tentative comptée, page en mode client | ✅ Conforme |
| **R-40** | CA-16 | 5 mots de passe faux, puis le bon | Bloqué : « Trop d'essais » | ✅ Conforme |
| **R-41** | CA-16 | Connexion envoyée sans le jeton du formulaire | Refusée : « La page a expiré » | ✅ Conforme |
| **R-42** | CA-18 | Le gérant touche « Se déconnecter » | Retour au mode client ; les pages du gérant ne sont plus accessibles | ✅ Conforme |
| **R-43** | CA-18 | Déconnexion par un lien piégé (sans jeton) | Refusée (403), le gérant reste connecté | ✅ Conforme |

### CA-17 · Actions du gérant refusées

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-44** | CA-17 | Chacune des 9 actions du gérant envoyée **sans être connecté** | Refus (403) et base inchangée | ✅ Conforme |
| **R-45** | CA-17 | Chacune des 9 actions envoyée **connecté mais sans le bon jeton** (attaque CSRF) | Refus (403) et base inchangée | ✅ Conforme |
| **R-46** | CA-17 | Ouvrir « Gestion des repas », « Commandes du jour » ou le compteur sans être connecté | Retour à la fenêtre de connexion / refus (403) | ✅ Conforme |

### CA-11 et CA-12 · Fiches repas et disponibilité

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-47** | CA-11 | Créer « Cari poulet » avec des options en double et des allergènes | Repas enregistré (8,50 €), options sans doublon, allergènes inexistants ignorés, pas encore à la carte | ✅ Conforme |
| **R-48** | CA-11 | « + » dans la gestion, puis « Retirer » sur la carte | Le repas apparaît sur la carte, puis disparaît et s'affiche « Retiré » dans la gestion | ✅ Conforme |
| **R-49** | CA-11 | Modifier nom, prix et description d'un repas | Formulaire prérempli ; la carte affiche aussitôt les nouvelles valeurs | ✅ Conforme |
| **R-50** | CA-11 | Nom vide, prix « abc », description trop longue, 7 options | Un message par erreur, aucun repas ajouté | ✅ Conforme |
| **R-51** | CA-11 | Modifier un repas qui n'existe plus | Message « Ce repas n'existe plus » | ✅ Conforme |
| **R-52** | CA-11 | Envoyer une vraie photo, puis supprimer le repas | Photo enregistrée sous un nom aléatoire, puis effacée avec le repas | ✅ Conforme |
| **R-53** | CA-11 | Envoyer un faux fichier image (texte, code PHP) | Refusé : « n'est pas une photo » | ✅ Conforme |
| **R-54** | CA-11 | Supprimer un repas déjà commandé | Repas supprimé, la commande garde le nom du plat | ✅ Conforme |
| **R-55** | CA-12 | Passer un plat en « Indisponible » | Affiché « Indisponible » aussitôt, commande impossible | ✅ Conforme |
| **R-56** | CA-12 | Remettre un plat disponible | Il peut de nouveau être choisi et commandé | ✅ Conforme |
| **R-57** | CA-12 | Valeurs invalides envoyées | Refus (400) | ✅ Conforme |

### Allergènes

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-58** | CA-11 | Ajouter l'allergène « kiwi » | Ajouté sous le nom « Kiwi » | ✅ Conforme |
| **R-59** | CA-11 | Ajouter « Gluten » (déjà présent) ou un nom vide | Refusé avec un message | ✅ Conforme |
| **R-60** | CA-11 | Supprimer un allergène utilisé, puis un inutilisé, puis sans choix | Refusé « utilisé par un repas », puis supprimé, puis « Choisissez l'allergène » | ✅ Conforme |

### CA-13 et CA-14 · Commandes du jour

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-61** | CA-13 | Le gérant ouvre « Commandes du jour » | Nom, prénom, téléphone cliquable, plats avec quantités, total | ✅ Conforme |
| **R-62** | CA-13 | Un client passe une nouvelle commande | Le compteur passe de 2 à 3 (signal de l'alerte) et la commande apparaît | ✅ Conforme |
| **R-63** | CA-13 | Une commande date de la veille | Elle n'apparaît pas dans les commandes du jour | ✅ Conforme |
| **R-64** | CA-14 | Marquer « Retirée », puis « Non retirée », puis un statut inconnu | Statuts enregistrés ; statut inconnu refusé (400) | ✅ Conforme |
| **R-65** | CA-14 | Supprimer une commande, puis « Tout supprimer » | Commande et ses lignes supprimées, puis plus aucune commande | ✅ Conforme |

### Mot de passe du gérant

| N° | Exigence | Scénario testé | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **R-66** | Sécurité | Mot de passe actuel faux, nouveau trop court, trop long, confirmation différente, identique à l'actuel | Refusé avec le bon message ; mot de passe inchangé | ✅ Conforme |
| **R-67** | Sécurité | Changement correct | Message de réussite, gérant toujours connecté, mot de passe haché ; l'ancien ne marche plus, le nouveau oui | ✅ Conforme |

---

## 🖐️ Tableau de recette · Tests manuels

| N° | Exigence | Scénario | Résultat attendu | Résultat obtenu |
| :--- | :--- | :--- | :--- | :--- |
| **M-01** | CA-01 | Ouvrir la carte et le panier sur mobile (375 px) | Photos lisibles, aucun défilement horizontal | ✅ Conforme (17/12/2026) |
| **M-02** | CA-03 | Toucher « Choisir » sur un plat | Fenêtre avec photo, description, allergènes, options, quantité − / + et bouton « Ajouter au panier · prix » | ✅ Conforme (17/12/2026) |
| **M-03** | CA-05 | Ajouter 2 cari camarons puis 1 quiche | Barre « Voir le panier (3) · 30,50 € » | ✅ Conforme (17/12/2026) |
| **M-04** | CA-05 | Dans le panier : passer à 3 cari camarons, retirer la quiche, recharger la page | Total 33,00 €, quiche retirée, panier conservé après rechargement | ✅ Conforme (17/12/2026) |
| **M-05** | CA-08 | Ouvrir le panier hors créneau | Horaires affichés, pas de bouton « Valider », panier gardé pour plus tard | ✅ Conforme (17/12/2026) |
| **M-06** | CA-09 | Valider une commande puis revenir à la carte | Le panier du navigateur est vidé | ✅ Conforme (16/12/2026) |
| **M-07** | CA-11 | Choisir une grande photo dans le formulaire repas | Aperçu affiché, photo réduite en WebP avant l'envoi | ✅ Conforme (16/12/2026) |
| **M-08** | CA-11 | Ajouter et retirer des allergènes dans le formulaire repas | Étiquettes triées de A à Z, allergène choisi grisé dans la liste | ✅ Conforme (16/12/2026) |
| **M-09** | CA-12 | Toucher « Retirer » sur la carte en mode administrateur | Demande de confirmation ; « Annuler » ne change rien | ✅ Conforme (16/12/2026) |
| **M-10** | CA-13 | Page « Commandes du jour » ouverte, son activé, un client commande | En moins d'une minute : nouvelle commande affichée et surlignée, compteur mis à jour, « ding-dong » | ⬜ À faire |
| **M-11** | CA-15 | Mode administrateur sur mobile (gestion des repas, commandes du jour) | Pages utilisables sans défilement horizontal | ✅ Conforme (16/12/2026) |
| **M-12** | Mise en ligne | Ouvrir `http://snacktipayet.wuaze.com` | Redirection automatique vers `https://`, cadenas affiché | ✅ Conforme (17/12/2026) |
| **M-13** | Mise en ligne · CA-06 | Pendant un créneau, passer une vraie commande sur le site en ligne et la voir dans « Commandes du jour » | Commande enregistrée, confirmation affichée, commande visible par le gérant | ✅ Conforme (17/12/2026) |
| **M-14** | Mise en ligne | Se connecter en ligne avec l'ancien mot de passe provisoire | Refusé (le mot de passe a été changé) | ✅ Conforme (17/12/2026) |
| **M-15** | Mise en ligne | Ouvrir le site en ligne dans Chrome après la demande de réexamen à Google (voir plus bas) | Plus de mention « Dangereux » à côté de l'adresse | ⬜ À faire |
| **M-16** | Mise en ligne · CA-11 | En mode administrateur sur le site en ligne, créer un nouveau repas | Repas enregistré et visible dans « Gestion des repas » | ✅ Conforme (17/12/2026) |
| **M-17** | Mise en ligne · CA-11 | Sur le site en ligne, enregistrer un repas sans prix | Enregistrement refusé avec un message sur le prix | ✅ Conforme (17/12/2026) |

---

## 📊 Couverture des critères d'acceptation

| Critère | Cas de recette |
| :--- | :--- |
| **CA-01** Affichage de la carte du jour | R-11, R-12, R-13, M-01 |
| **CA-02** Plat épuisé | R-14 |
| **CA-03** Fenêtre de détail | R-15, M-02 |
| **CA-04** Pas de boissons | R-16 |
| **CA-05** Panier multi-repas | R-18, M-03, M-04 |
| **CA-06** Validation sans compte | R-19, R-20, R-21, R-22, M-13 |
| **CA-07** Formulaire incomplet | R-26, R-27, R-28 |
| **CA-08** Hors créneau | R-29, R-30, M-05 |
| **CA-09** Confirmation | R-23, R-24, R-25, M-06 |
| **CA-10** Plat épuisé avant validation | R-31, R-32 |
| **CA-11** Fiches repas | R-47 à R-54, R-58 à R-60, M-07, M-08, M-16, M-17 |
| **CA-12** Passage en indisponible | R-55, R-56, R-57, M-09 |
| **CA-13** Commandes du jour | R-61, R-62, R-63, M-10 |
| **CA-14** Retraits et suppression | R-64, R-65 |
| **CA-15** Connexion depuis la page client | R-37, R-38, M-11 |
| **CA-16** Mot de passe incorrect | R-39, R-40, R-41 |
| **CA-17** Invisibilité pour les clients | R-17, R-44, R-45, R-46 |
| **CA-18** Déconnexion | R-42, R-43 |
| **Sécurité et RGPD** | R-05 à R-10, R-33 à R-36, R-66, R-67, R-68 |
| **Mise en ligne** | M-12 à M-17 |

**Bilan au 17/12/2026 :** les 18 critères d'acceptation sont couverts. 68 / 68 tests automatiques et 15 / 17 tests manuels sont conformes ; M-10 (alerte sonore) et M-15 (alerte « Dangereux » levée) restent à faire.

---

## 🚩 Alerte « Dangereux » dans Chrome (M-15)

Le 17/12/2026, Chrome affichait « Dangereux » à côté de l'adresse du site en ligne. Ce n'est **pas** un problème de HTTPS (le site est en HTTPS, M-12) : c'est **Google Safe Browsing**, qui avait classé `snacktipayet.wuaze.com` parmi les pages qui « incitent à fournir des informations personnelles » (vérifiable sur [transparencyreport.google.com/safe-browsing/search](https://transparencyreport.google.com/safe-browsing/search?url=snacktipayet.wuaze.com)).

**Cause probable :** fausse alerte. Un site tout neuf, sur un sous-domaine gratuit, dont la page d'accueil contenait (caché) un champ mot de passe, ressemble pour les robots à une fausse page de connexion.

**Correction dans le code :** le formulaire « Espace gérant » n'est plus écrit dans la carte vue par les clients, seulement quand on touche le lien « Espace gérant » (R-68).

**Demande de réexamen à Google** (à faire par le propriétaire du site, une fois la correction en ligne) :

1. Ouvrir [Google Search Console](https://search.google.com/search-console) et ajouter la propriété **« Préfixe de l'URL »** `https://snacktipayet.wuaze.com/`.
2. Valider la propriété avec la méthode **« Fichier HTML »** : télécharger le fichier proposé et l'envoyer avec FileZilla à la racine du site (`/snacktipayet.wuaze.com/htdocs/`), puis cliquer « Valider ».
3. Menu **Sécurité et actions manuelles → Problèmes de sécurité** : cliquer **« Demander un examen »** et expliquer la correction, par exemple : *« Site de commande de repas d'un snack. Le formulaire de connexion du gérant était présent (caché) sur la page d'accueil ; il n'apparaît plus que sur demande. Le site ne collecte que nom, prénom et téléphone pour le retrait des commandes, sans paiement en ligne. »*
4. Attendre la réponse de Google (de quelques jours à quelques semaines), puis refaire M-15.

---

## ▶️ Lancer les tests automatiques

1. Dans XAMPP, démarrez **Apache** et **MySQL**.
2. Dans un terminal ouvert dans le dossier du projet :

```powershell
C:\xampp\php\php.exe tests\regression.php
```

Le terminal affiche chaque cas de recette avec son numéro, puis un bilan :

```
CA-05 à CA-10 · Panier et commande
  ✔ R-18 · CA-05 · La page panier contient le formulaire et le rappel du paiement
  ✔ R-19 · CA-06 · Une commande valide est enregistrée
  ...
TOUT EST BON · 68 réussi(s), 0 en échec sur 68
```

Si un cas échoue, il est affiché en rouge avec la raison. Il suffit de chercher son numéro dans le tableau ci-dessus pour savoir quelle exigence est touchée :

```
✘ R-19 · CA-06 · Une commande valide est enregistrée
    Total (2 × 11 € + 9 €) (attendu : '31.00', obtenu : '20.00')
```

Après une exécution, mettez à jour la date de « Dernière exécution » et la colonne « Résultat obtenu » (❌ Non conforme pour un cas en échec).

### Options

| Option | Effet |
| :--- | :--- |
| `--filtre=R-19` | Lance seulement le cas R-19. Marche aussi avec un critère (`--filtre=CA-06`) ou une rubrique (`--filtre=Sécurité`). |
| `--url=http://localhost/MonDossier/` | Adresse du site en local, si le dossier n'a pas le nom habituel. |
| `--garder-base` | Garde la base de test à la fin, pour l'examiner dans phpMyAdmin. |

Le script renvoie le code de sortie `0` si tout est bon, `1` s'il y a un échec et `2` s'il n'a pas pu démarrer (Apache ou MySQL arrêté…). Il peut donc servir plus tard dans une intégration continue.

---

## 🛡️ Vos données ne sont jamais touchées

- Les tests automatiques utilisent une **base à part**, `snack_ti_payet_test`, créée à partir de `script/SQL/snack_ti_payet.sql`, **remise à zéro avant chaque cas** puis supprimée à la fin. L'ordre des cas n'a donc pas d'importance.
- Comment le site sait qu'il est testé : le script écrit un jeton aléatoire dans `tests/.jeton-test` et l'envoie dans l'en-tête `X-Test-Regression` de chaque requête. La classe `ModeTest` (`php/ModeTest.php`) compare les deux ; si c'est le bon jeton, le site lit la base de test et accepte le créneau imposé par le test (`X-Test-Creneau` : `midi`, `soir` ou `ferme`). On peut donc tester « commandes ouvertes » et « commandes fermées » à n'importe quelle heure (R-29, R-30).
- **En ligne, ce mode n'existe pas** : il exige `MODE_DEVELOPPEMENT` à `true`, et le dossier `tests/` n'est pas envoyé sur le serveur (il est de toute façon bloqué par le `.htaccess`, voir R-05).
- Les photos envoyées pendant les tests sont effacées à la fin ; les photos du projet sont sauvegardées au début et remises si besoin.
- Le jeton du mode test est effacé à la fin (`tests/.jeton-test` est aussi dans `.gitignore`).

---

## ➕ Ajouter un cas de recette (nouvelle fonctionnalité)

1. **Dans le tableau** : ajoutez une ligne avec le numéro suivant (**R-69** pour un test automatique, **M-18** pour un test manuel), l'exigence, le scénario et le résultat attendu. Ajoutez le numéro dans le tableau de couverture.
2. **Dans `tests/regression.php`** (test automatique) : copiez un bloc existant dans la bonne rubrique et donnez-lui **le même numéro** :

```php
test("R-69 · CA-12 · Un plat remis disponible peut être commandé", function () {
    $gerant = gerantConnecte();
    actionGerant($gerant, 'majDisponibilite.php', ['idRepas' => 3, 'disponible' => '1', 'retour' => 'gestion']);

    $reponse = commander(client(), [[3, 'Avec piment', 1]]);
    verifierRedirection('confirmation.php', $reponse);
    verifierEgal(3, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Une commande en plus");
});
```

3. Lancez les tests, puis remplissez la colonne « Résultat obtenu ».

Chaque cas **repart d'une base neuve** (les données de `script/SQL/snack_ti_payet.sql`).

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
| `verifier`, `verifierEgal`, `verifierStatut`, `verifierContient`, `verifierNeContientPas`, `verifierRedirection` | Les vérifications : la première qui échoue arrête le cas et affiche son message. |
| `fichierPng()` / `fichierTexte(...)` | Fichiers pour tester l'envoi de photo. |

### Si un cas échoue après une modification

1. Cherchez son numéro dans le tableau : il indique l'exigence touchée et le résultat attendu.
2. Lisez le message du terminal : il dit ce qui était attendu et ce qui a été obtenu.
3. Relancez seulement ce cas avec `--filtre=R-..` pendant la correction.
4. Si c'est le comportement voulu qui a changé (nouvelle règle validée par le gérant), mettez à jour **en même temps** le code, le test et la ligne du tableau.
