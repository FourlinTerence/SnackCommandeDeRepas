<?php
// ============================================================
// Tests de régression du Snack Ti Payet (voir docs/07-cahier-de-recette.md)
//
// Lancement (XAMPP : Apache et MySQL démarrés), depuis le dossier du projet :
//     C:\xampp\php\php.exe tests\regression.php
//
// Options :
//     --filtre=R-19        lance seulement les tests dont le nom contient « R-19 » (ou « CA-06 »...)
//     --url=http://...     adresse du site en local (par défaut : http://localhost/<dossier du projet>/)
//     --garder-base        ne supprime pas la base de test à la fin (pour l'examiner dans phpMyAdmin)
//
// Le script travaille sur une base À PART (« snack_ti_payet_test »), recréée avant chaque
// test : vos repas et vos commandes ne sont jamais touchés.
//
// AJOUTER UN TEST (nouvelle fonctionnalité) : copier un bloc « test(...) » ci-dessous,
// dans la bonne rubrique, lui donner le numéro de recette suivant (R-69, R-70...),
// ajouter la même ligne dans le cahier de recette (docs/07-cahier-de-recette.md),
// puis relancer le script. Chaque test repart d'une base neuve.
// ============================================================

if (PHP_SAPI !== 'cli') {
    exit("Ce script se lance dans un terminal.");
}

$racineProjet = dirname(__DIR__);
require $racineProjet . '/php/BDD/config.php';
require __DIR__ . '/outilsTests.php';

// couleurs dans le terminal Windows
if (function_exists('sapi_windows_vt100_support')) {
    @sapi_windows_vt100_support(STDOUT, true);
}
function couleur($code, $texte)
{
    return "\033[" . $code . "m" . $texte . "\033[0m";
}

// ------------------------------------------------------------
// Préparation
// ------------------------------------------------------------

if (!MODE_DEVELOPPEMENT) {
    fwrite(STDERR, "Les tests ne se lancent qu'en local : MODE_DEVELOPPEMENT doit valoir true dans php/BDD/config.php.\n");
    exit(2);
}
if (!extension_loaded('curl')) {
    fwrite(STDERR, "L'extension PHP « curl » est nécessaire (activez-la dans php.ini).\n");
    exit(2);
}

$options = getopt('', ['url:', 'filtre:', 'garder-base']);
Navigateur::$racineSite = rtrim($options['url'] ?? 'http://localhost/' . basename($racineProjet), '/') . '/';
$filtre = $options['filtre'] ?? null;

// mot de passe provisoire du gérant, lu dans le script SQL (c'est celui de la base de test)
BaseTest::$scriptSql = file_get_contents($racineProjet . '/script/SQL/snack_ti_payet.sql');
if (!preg_match('/mot de passe provisoire : (\S+)/', BaseTest::$scriptSql, $trouve)) {
    fwrite(STDERR, "Mot de passe provisoire introuvable dans script/SQL/snack_ti_payet.sql.\n");
    exit(2);
}
define('MOT_DE_PASSE_PROVISOIRE', $trouve[1]);

// jeton du mode test : le site utilise la base de test seulement s'il le reçoit
Navigateur::$jetonTest = bin2hex(random_bytes(32));
file_put_contents(__DIR__ . '/.jeton-test', Navigateur::$jetonTest);

// Les photos sont partagées entre la vraie base et la base de test : on en garde une copie
// pour remettre toute photo effacée par erreur, et on efface celles ajoutées par les tests.
$dossierPhotos = $racineProjet . '/images/repas';
$photosAvant = scandir($dossierPhotos);
$copiePhotos = sys_get_temp_dir() . '/snack-test-photos-' . bin2hex(random_bytes(4));
mkdir($copiePhotos);
foreach ($photosAvant as $fichier) {
    if (is_file($dossierPhotos . '/' . $fichier)) {
        copy($dossierPhotos . '/' . $fichier, $copiePhotos . '/' . $fichier);
    }
}

BaseTest::$nom = BDD_NOM . '_test';

// ménage à la fin, même si le script s'arrête sur une erreur
register_shutdown_function(function () use ($dossierPhotos, $photosAvant, $copiePhotos, $options) {
    @unlink(__DIR__ . '/.jeton-test');
    foreach (array_diff(scandir($dossierPhotos), $photosAvant) as $fichier) {
        if (preg_match('/^repas-[a-f0-9]+\.(webp|jpe?g|png)$/', $fichier)) {
            @unlink($dossierPhotos . '/' . $fichier);
        }
    }
    foreach (array_diff(scandir($copiePhotos), ['.', '..']) as $fichier) {
        if (!is_file($dossierPhotos . '/' . $fichier)) {
            copy($copiePhotos . '/' . $fichier, $dossierPhotos . '/' . $fichier);
        }
        @unlink($copiePhotos . '/' . $fichier);
    }
    @rmdir($copiePhotos);
    if (!isset($options['garder-base'])) {
        try {
            BaseTest::supprimer();
        } catch (Throwable $e) {
        }
    }
});

try {
    BaseTest::creer();
} catch (Throwable $e) {
    fwrite(STDERR, "Impossible de créer la base de test : " . $e->getMessage() . "\nMySQL est-il démarré ?\n");
    exit(2);
}

// ------------------------------------------------------------
// Liste des tests
// ------------------------------------------------------------

$tests = [];
$rubriqueEnCours = '';

function rubrique($titre)
{
    global $rubriqueEnCours;
    $rubriqueEnCours = $titre;
}

function test($nom, callable $fonction)
{
    global $tests, $rubriqueEnCours;
    $tests[] = ['rubrique' => $rubriqueEnCours, 'nom' => $nom, 'fonction' => $fonction];
}

// ============================================================
rubrique("Qualité du code");
// ============================================================

test("R-01 · Aucune erreur de syntaxe dans les fichiers PHP", function () use ($racineProjet) {
    $fichiers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racineProjet, FilesystemIterator::SKIP_DOTS));
    $chemins = [];
    foreach ($fichiers as $fichier) {
        $chemin = substr(str_replace('\\', '/', $fichier->getPathname()), strlen($racineProjet) + 1);
        if ($fichier->getExtension() === 'php' && !preg_match('#^(\.git|deploiement|figma-plugin|\.agents?)/#', $chemin)) {
            $chemins[] = escapeshellarg($chemin);
        }
    }
    // PHP 8.3 et plus : « php -l » vérifie tous les fichiers en un seul lancement
    chdir($racineProjet);
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . implode(' ', $chemins) . ' 2>&1', $sortie, $code);
    $erreurs = preg_grep('/^(PHP )?Parse error|^Errors parsing/', $sortie);
    verifier($code === 0 && empty($erreurs), "Erreur de syntaxe :\n        " . implode("\n        ", $erreurs ?: $sortie));
});

test("R-02 · Aucune erreur de syntaxe dans les fichiers JavaScript", function () use ($racineProjet) {
    exec('node --version 2>&1', $version, $code);
    if ($code !== 0) {
        throw new TestIgnore("Node.js n'est pas installé.");
    }
    $chemins = array_map('escapeshellarg', glob($racineProjet . '/script/JS/*.js'));
    exec('node ' . escapeshellarg(__DIR__ . '/verifierSyntaxe.js') . ' ' . implode(' ', $chemins) . ' 2>&1', $sortie, $code);
    verifier($code === 0, "Erreur de syntaxe :\n        " . implode("\n        ", $sortie));
});

// ============================================================
rubrique("Mode test");
// ============================================================

test("R-03 · Les tests utilisent la base de test", function () {
    BaseTest::executer("INSERT INTO repas (Nom_Repas, Prix, Disponible, Affiche_Carte) VALUES ('Plat témoin des tests', 1, 1, 1)");
    verifierContient(client()->get('index.php'), 'Plat témoin des tests', "Le site n'utilise pas la base de test.");
});

test("R-04 · Sans le jeton du mode test, le site garde la vraie base", function () {
    BaseTest::executer("INSERT INTO repas (Nom_Repas, Prix, Disponible, Affiche_Carte) VALUES ('Plat témoin des tests', 1, 1, 1)");
    $visiteur = client();
    $visiteur->modeTest = false;
    $page = $visiteur->get('index.php');
    verifierStatut(200, $page);
    verifierNeContientPas($page, 'Plat témoin des tests', "Le mode test s'active sans le jeton !");
});

// ============================================================
rubrique("Sécurité");
// ============================================================

test("R-05 · Les fichiers internes sont introuvables depuis le navigateur (404)", function () {
    $fichiers = [
        'php/BDD/config.php', 'php/BDD/config.exemple.php', 'php/BDD/connexionbdd.php',
        'php/BDD/GestionRepas.php', 'php/BDD/GestionCommandes.php', 'php/BDD/GestionAdministrateur.php',
        'php/Securite.php', 'php/Creneau.php', 'php/outils.php', 'php/ModeTest.php',
        'module/moduleFooter.php', 'script/SQL/snack_ti_payet.sql', 'docs/01-cadrage.md',
        'tests/regression.php', 'tests/outilsTests.php', '.git/config',
    ];
    $visibles = [];
    foreach ($fichiers as $fichier) {
        $statut = client()->get($fichier)->statut;
        if ($statut !== 404) {
            $visibles[] = $fichier . ' (' . $statut . ')';
        }
    }
    verifier(empty($visibles), "Fichiers accessibles : " . implode(', ', $visibles));
});

test("R-06 · Le dossier des photos ne liste pas son contenu", function () {
    verifierStatut(403, client()->get('images/repas/'));
});

test("R-07 · Les en-têtes de sécurité sont envoyés", function () {
    $page = client()->get('index.php');
    $attendus = [
        'x-content-type-options' => 'nosniff',
        'x-frame-options' => 'DENY',
        'referrer-policy' => 'same-origin',
    ];
    foreach ($attendus as $nom => $valeur) {
        verifierEgal($valeur, $page->entetes[$nom] ?? null, "En-tête " . $nom);
    }
    verifierContient($page->entetes['content-security-policy'] ?? '', "script-src 'self'", "Politique CSP absente ou modifiée");
    verifier(!isset($page->entetes['x-powered-by']), "L'en-tête X-Powered-By révèle la version de PHP.");
});

test("R-08 · Le cookie de session est protégé (HttpOnly, SameSite=Strict)", function () {
    $page = client()->get('index.php');
    $cookie = implode("\n", $page->cookies);
    verifierContient($cookie, 'SnackTiPayet=', "Pas de cookie de session.");
    verifier(stripos($cookie, 'httponly') !== false, "Cookie de session sans HttpOnly.");
    verifier(stripos($cookie, 'samesite=strict') !== false, "Cookie de session sans SameSite=Strict.");
});

test("R-09 · Un identifiant de session inventé est remplacé", function () {
    $visiteur = client();
    $visiteur->imposerCookie('SnackTiPayet', 'sessioninventeeparunpirate123');
    $visiteur->get('index.php');
    verifier($visiteur->cookie('SnackTiPayet') !== 'sessioninventeeparunpirate123', "Le site accepte un identifiant de session imposé.");
});

test("R-10 · Un nom de plat contenant du HTML est affiché sans être exécuté", function () {
    BaseTest::executer("INSERT INTO repas (Nom_Repas, Description, Prix, Disponible, Affiche_Carte) VALUES ('<script>alert(1)</script>', '<img src=x onerror=alert(2)>', 5, 1, 1)");
    $page = client()->get('index.php');
    verifierNeContientPas($page, '<script>alert(1)</script>', "Faille XSS : le nom du plat n'est pas échappé.");
    verifierNeContientPas($page, '<img src=x onerror', "Faille XSS : la description n'est pas échappée.");
    verifierContient($page, '&lt;script&gt;alert(1)&lt;/script&gt;');
});

// Un champ mot de passe sur la page d'accueil d'un site neuf fait croire aux robots
// anti-hameçonnage (Google Safe Browsing) à une fausse page de connexion : site « Dangereux ».
test("R-68 · Sécurité · Les pages des clients ne contiennent aucun champ mot de passe", function () {
    foreach (['index.php', 'panier.php'] as $pageClient) {
        $page = client()->get($pageClient);
        verifierNeContientPas($page, 'type="password"', "La page " . $pageClient . " contient un champ mot de passe.");
        verifierNeContientPas($page, 'connexionAdmin.php', "La page " . $pageClient . " contient le formulaire de connexion du gérant.");
    }
    verifierContient(client()->get('index.php?connexion=1'), 'type="password"', "Le lien « Espace gérant » doit toujours afficher le formulaire.");
});

// ============================================================
rubrique("CA-01 à CA-04 · Carte du jour");
// ============================================================

test("R-11 · CA-01 · Les plats du jour s'affichent avec nom, prix et photo", function () {
    $page = client()->get('index.php');
    verifierStatut(200, $page);
    foreach (['Cari camarons' => '11,00 €', 'Rougail saucisse' => '9,00 €', 'Cari crevettes' => '10,50 €'] as $nom => $prix) {
        verifierContient($page, '<h2 class="carteRepasNom">' . $nom . '</h2>');
        verifierContient($page, $prix);
    }
    verifierContient($page, 'src="images/repas/cari-camarons.webp"');
});

test("R-12 · CA-01 · Les repas retirés de la carte ne s'affichent pas", function () {
    $page = client()->get('index.php');
    verifierNeContientPas($page, 'Poulet persillade');
    verifierNeContientPas($page, 'Quiche');
});

test("R-13 · CA-01 · Message quand aucun repas n'est à la carte", function () {
    BaseTest::executer("UPDATE repas SET Affiche_Carte = 0");
    verifierContient(client()->get('index.php'), 'Pas de repas à la carte');
});

test("R-14 · CA-02 · Un plat épuisé reste affiché, bouton bloqué", function () {
    $page = client()->get('index.php');
    verifier((bool) preg_match('#id="repas-3".*?Indisponible.*?disabled>\s*Épuisé#s', $page->corps), "Cari crevettes devrait être « Indisponible » avec le bouton « Épuisé » désactivé.");
    verifier(!isset(donneesCarte($page)[3]), "Un plat épuisé ne doit pas pouvoir s'ouvrir dans la fenêtre de détail.");
});

test("R-15 · CA-03 · La fenêtre de détail reçoit description, allergènes et options", function () {
    $donnees = donneesCarte(client()->get('index.php'));
    verifierEgal('Cari camarons', $donnees[1]['nom'] ?? null, "Nom du plat");
    verifierEgal(11, $donnees[1]['prix'] ?? null, "Prix du plat");
    verifier(str_contains($donnees[1]['description'], 'curcuma'), "Description absente.");
    verifierEgal(['Crustacés'], $donnees[1]['allergenes'], "Allergènes du cari camarons");
    verifierEgal(['Avec piment', 'Sans piment'], $donnees[1]['options'], "Options du cari camarons");
});

test("R-16 · CA-04 · Aucune boisson n'est proposée en ligne", function () {
    $page = client()->get('index.php');
    foreach (donneesCarte($page) as $repas) {
        foreach ($repas['options'] as $option) {
            verifier(stripos($option, 'boisson') === false, "Une option propose une boisson : " . $option);
        }
    }
    verifierContient($page, 'Boissons en vente sur place');
});

test("R-17 · CA-17 · Un client ne voit aucun bouton de gestion", function () {
    $page = client()->get('index.php');
    verifierNeContientPas($page, 'Mode administrateur');
    verifierNeContientPas($page, 'majDisponibilite.php');
    verifierNeContientPas($page, 'majAfficheCarte.php');
    verifierContient($page, 'Espace gérant');
});

// ============================================================
rubrique("CA-05 à CA-10 · Panier et commande");
// ============================================================

test("R-18 · CA-05 · La page panier contient le formulaire et le rappel du paiement", function () {
    $page = client()->get('panier.php');
    verifierStatut(200, $page);
    foreach (['name="nom"', 'name="prenom"', 'name="telephone"', 'name="panier"', 'name="siteWeb"', 'id="boutonValider"', 'espèces uniquement', 'script/JS/pagePanier.js'] as $morceau) {
        verifierContient($page, $morceau);
    }
});

test("R-19 · CA-06 · Une commande valide est enregistrée", function () {
    $client = client();
    $reponse = commander($client, [[1, 'Sans piment', 2], [2, 'Avec piment', 1]]);
    verifierRedirection('confirmation.php', $reponse);

    $commande = BaseTest::lignes("SELECT * FROM commande ORDER BY ID_Commande DESC LIMIT 1")[0];
    verifierEgal('Payet', $commande['Nom_Client'], "Nom");
    verifierEgal('Marie-Josée', $commande['Prenom_Client'], "Prénom");
    verifierEgal('0692112233', $commande['Telephone'], "Téléphone (sans espaces)");
    verifierEgal('midi', $commande['Creneau'], "Créneau");
    verifierEgal('a_preparer', $commande['Statut'], "Statut");
    verifierEgal('31.00', $commande['Total'], "Total (2 × 11 € + 9 €)");

    $lignes = BaseTest::lignes("SELECT Nom_Repas, Quantite, Option_Choisie, Prix_Unitaire FROM ligne_commande WHERE ID_Commande = ? ORDER BY ID_Ligne", [$commande['ID_Commande']]);
    verifierEgal(2, count($lignes), "Nombre de lignes");
    verifierEgal(['Nom_Repas' => 'Cari camarons', 'Quantite' => 2, 'Option_Choisie' => 'Sans piment', 'Prix_Unitaire' => '11.00'], $lignes[0], "Première ligne");
});

test("R-20 · CA-06 · Le créneau du soir est enregistré", function () {
    commander(client('soir'), [[2, 'Sans piment', 1]]);
    verifierEgal('soir', BaseTest::valeur("SELECT Creneau FROM commande ORDER BY ID_Commande DESC LIMIT 1"), "Créneau");
});

test("R-21 · CA-06 · Les numéros +262 et +33 sont acceptés", function () {
    foreach (['+262 692 11 22 33', '+33 6 12 34 56 78'] as $numero) {
        verifierRedirection('confirmation.php', commander(client(), [[2, 'Sans piment', 1]], ['telephone' => $numero]), "Numéro " . $numero . " refusé");
    }
});

test("R-22 · CA-06 · Le prix envoyé par le navigateur est ignoré", function () {
    $client = client();
    $panier = json_encode([['idRepas' => 1, 'option' => 'Avec piment', 'quantite' => 1, 'prix' => 0.01, 'nom' => 'Gratuit']]);
    commander($client, [], ['panier' => $panier]);
    verifierEgal('11.00', BaseTest::valeur("SELECT Total FROM commande ORDER BY ID_Commande DESC LIMIT 1"), "Le total doit venir de la base");
});

test("R-23 · CA-09 · L'écran de confirmation récapitule la commande", function () {
    $client = client();
    $page = $client->suivre(commander($client, [[1, 'Sans piment', 2], [2, 'Avec piment', 1]]));
    $id = BaseTest::valeur("SELECT MAX(ID_Commande) FROM commande");
    verifierStatut(200, $page);
    verifierContient($page, 'Commande enregistrée');
    verifierContient($page, 'n° ' . $id);
    verifierContient($page, '31,00 €');
    verifierContient($page, 'Cari camarons');
    verifierContient($page, 'Sans piment');
    verifierContient($page, 'script/JS/confirmation.js', "Le panier du navigateur ne serait pas vidé.");
});

test("R-24 · CA-09 · Sans commande, la confirmation renvoie vers la carte", function () {
    verifierRedirection('index.php', client()->get('confirmation.php'));
});

test("R-25 · CA-09 · Une commande supprimée par le gérant n'est plus affichée", function () {
    $client = client();
    commander($client, [[2, 'Sans piment', 1]]);
    BaseTest::executer("DELETE FROM commande");
    verifierRedirection('index.php', $client->get('confirmation.php'));
});

test("R-26 · CA-07 · Champs vides : la commande est refusée avec un message par champ", function () {
    $client = client();
    $reponse = commander($client, [[1, 'Sans piment', 1]], ['nom' => '', 'prenom' => '  ', 'telephone' => '']);
    verifierRedirection('panier.php', $reponse);
    $page = $client->suivre($reponse);
    verifierContient($page, 'Indiquez votre nom.');
    verifierContient($page, 'Indiquez votre prénom.');
    verifierContient($page, 'Indiquez votre numéro de téléphone.');
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-27 · CA-07 · Nom avec chiffres et téléphone invalide sont refusés", function () {
    $client = client();
    $page = $client->suivre(commander($client, [[1, 'Sans piment', 1]], ['nom' => 'R2D2', 'telephone' => '12345']));
    verifierContient($page, 'Le nom ne doit contenir que des lettres');
    verifierContient($page, 'Numéro invalide');
    verifierContient($page, 'value="R2D2"', "La valeur saisie doit être gardée dans le formulaire.");
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-28 · CA-07 · Panier vide, illisible ou quantités hors limites refusés", function () {
    $cas = [
        'panier vide' => json_encode([]),
        'JSON illisible' => '{pas du json',
        'quantité 0' => json_encode([['idRepas' => 1, 'option' => 'Sans piment', 'quantite' => 0]]),
        'quantité 21' => json_encode([['idRepas' => 1, 'option' => 'Sans piment', 'quantite' => 21]]),
        'plus de 30 lignes' => json_encode(array_fill(0, 31, ['idRepas' => 2, 'option' => 'Sans piment', 'quantite' => 1])),
        'repas inexistant' => json_encode([['idRepas' => 999, 'option' => '', 'quantite' => 1]]),
    ];
    foreach ($cas as $description => $panier) {
        $reponse = commander(client(), [], ['panier' => $panier]);
        verifierRedirection('panier.php', $reponse, "Cas « " . $description . " » non refusé");
    }
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-29 · CA-08 · Hors créneau, la commande est refusée et les horaires affichés", function () {
    $client = client('ferme');
    $panier = $client->get('panier.php');
    verifierContient($panier, 'Commandes fermées');
    verifierNeContientPas($panier, 'id="boutonValider"', "Le bouton Valider ne doit pas être proposé hors créneau.");

    $page = $client->suivre(commander($client, [[1, 'Sans piment', 1]]));
    verifierContient($page, 'Les commandes en ligne sont fermées');
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-30 · CA-08 · La carte affiche l'état des commandes", function () {
    verifierContient(client('midi')->get('index.php'), "Commandes ouvertes jusqu'à 11 h");
    verifierContient(client('soir')->get('index.php'), "Commandes ouvertes jusqu'à 19 h");
    verifierContient(client('ferme')->get('index.php'), 'Commandes fermées');
});

test("R-31 · CA-10 · Un plat épuisé juste avant la validation bloque la commande", function () {
    $client = client();
    $page = $client->suivre(commander($client, [[2, 'Sans piment', 1], [3, 'Avec piment', 1]]));
    verifierContient($page, 'vient d&#039;être épuisé');
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Rien ne doit être enregistré (même le plat disponible)");
    verifierEgal(3, BaseTest::valeur("SELECT COUNT(*) FROM ligne_commande"), "Aucune ligne ne doit être ajoutée");
});

test("R-32 · CA-10 · Un plat retiré de la carte ou une option inconnue bloquent la commande", function () {
    $client = client();
    verifierContient($client->suivre(commander($client, [[4, '', 1]])), 'plus à la carte');
    verifierContient($client->suivre(commander($client, [[1, 'Piment extra fort', 1]])), 'n&#039;existe plus');
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-33 · Sécurité · Commande sans jeton anti-CSRF refusée", function () {
    $client = client();
    $page = $client->suivre(commander($client, [[1, 'Sans piment', 1]], ['jeton' => 'faux']));
    verifierContient($page, 'La page a expiré');
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-34 · Sécurité · Champ piège rempli (robot) : commande refusée", function () {
    $client = client();
    $page = $client->suivre(commander($client, [[1, 'Sans piment', 1]], ['siteWeb' => 'http://spam.example']));
    verifierContient($page, "n&#039;a pas pu être envoyée");
    verifierEgal(2, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Aucune commande ne doit être ajoutée");
});

test("R-35 · Sécurité · Au-delà de 6 commandes en 15 minutes, la 7e est refusée", function () {
    $client = client();
    for ($numero = 1; $numero <= 6; $numero++) {
        verifierRedirection('confirmation.php', commander($client, [[2, 'Sans piment', 1]]), "Commande n° " . $numero . " refusée à tort");
    }
    verifierContient($client->suivre(commander($client, [[2, 'Sans piment', 1]])), 'Trop de commandes envoyées');
    verifierEgal(8, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "2 commandes de départ + 6");
});

test("R-36 · RGPD · Les commandes de plus de 30 jours sont effacées", function () {
    BaseTest::executer("UPDATE commande SET Date_Commande = NOW() - INTERVAL 31 DAY WHERE ID_Commande = 1");
    commander(client(), [[2, 'Sans piment', 1]]);
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM commande WHERE ID_Commande = 1"), "La vieille commande devrait être supprimée");
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM ligne_commande WHERE ID_Commande = 1"), "Ses lignes aussi");
});

// ============================================================
rubrique("CA-15 à CA-18 · Connexion du gérant");
// ============================================================

test("R-37 · CA-15 · Le lien « Espace gérant » ouvre la fenêtre de connexion", function () {
    $page = client()->get('index.php?connexion=1');
    verifierContient($page, 'id="fenetreConnexion" aria-labelledby="titreConnexion" data-ouvrir');
});

test("R-38 · CA-15 · Le bon mot de passe active le mode administrateur", function () {
    $gerant = client();
    $jeton = jetonDe($gerant->get('index.php?connexion=1'));
    $sessionAvant = $gerant->cookie('SnackTiPayet');
    verifierRedirection('index.php', $gerant->post('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => MOT_DE_PASSE_PROVISOIRE]));
    verifier($gerant->cookie('SnackTiPayet') !== $sessionAvant, "L'identifiant de session doit changer à la connexion.");

    $page = $gerant->get('index.php');
    verifierContient($page, 'Mode administrateur');
    verifierContient($page, 'Commandes du jour (2)');
    verifierContient($page, 'majDisponibilite.php');
    verifierContient($page, 'Se déconnecter');
});

test("R-39 · CA-16 · Un mauvais mot de passe est refusé", function () {
    $visiteur = client();
    $jeton = jetonDe($visiteur->get('index.php?connexion=1'));
    $reponse = $visiteur->post('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => "' OR '1'='1"]);
    verifierRedirection('index.php?connexion=1', $reponse);
    $page = $visiteur->suivre($reponse);
    verifierContient($page, 'Mot de passe incorrect.');
    verifierNeContientPas($page, 'Mode administrateur');
    verifierEgal(1, BaseTest::valeur("SELECT COUNT(*) FROM tentative_connexion"), "La tentative doit être comptée");
});

test("R-40 · CA-16 · Après 5 erreurs, même le bon mot de passe est bloqué", function () {
    $visiteur = client();
    for ($essai = 1; $essai <= 5; $essai++) {
        $jeton = jetonDe($visiteur->get('index.php?connexion=1'));
        $visiteur->post('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => 'mauvais' . $essai]);
    }
    $jeton = jetonDe($visiteur->get('index.php?connexion=1'));
    $page = $visiteur->postEtSuivre('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => MOT_DE_PASSE_PROVISOIRE]);
    verifierContient($page, "Trop d&#039;essais");
    verifierNeContientPas($page, 'Mode administrateur');
});

test("R-41 · CA-16 · Connexion sans jeton anti-CSRF refusée", function () {
    $visiteur = client();
    $visiteur->get('index.php');
    $page = $visiteur->postEtSuivre('php/BDD/connexionAdmin.php', ['jeton' => 'faux', 'motDePasse' => MOT_DE_PASSE_PROVISOIRE]);
    verifierContient($page, 'La page a expiré');
    verifierNeContientPas($page, 'Mode administrateur');
});

test("R-42 · CA-18 · La déconnexion ramène au mode client", function () {
    $gerant = gerantConnecte();
    $reponse = actionGerant($gerant, 'deconnexionAdmin.php', [], 'index.php');
    verifierRedirection('index.php', $reponse);
    verifierNeContientPas($gerant->get('index.php'), 'Mode administrateur');
    verifierRedirection('index.php?connexion=1', $gerant->get('gestionRepas.php'));
});

test("R-43 · CA-18 · Déconnexion sans jeton refusée (lien piégé)", function () {
    $gerant = gerantConnecte();
    verifierStatut(403, $gerant->post('php/BDD/deconnexionAdmin.php', []));
    verifierContient($gerant->get('index.php'), 'Mode administrateur', "Le gérant ne doit pas être déconnecté.");
});

// ============================================================
rubrique("CA-17 · Actions du gérant refusées sans connexion");
// ============================================================

// tous les scripts réservés au gérant, avec des valeurs qui marcheraient s'il était connecté
function actionsReservees()
{
    return [
        'enregistrementRepas.php' => ['nom' => 'Pirate', 'prix' => '1'],
        'deleteRepas.php' => ['idRepas' => 1],
        'majDisponibilite.php' => ['idRepas' => 1, 'disponible' => '0'],
        'majAfficheCarte.php' => ['idRepas' => 1, 'afficheCarte' => '0'],
        'majStatutCommande.php' => ['idCommande' => 1, 'statut' => 'retiree'],
        'deleteCommande.php' => ['toutes' => '1'],
        'insertionAllergene.php' => ['nomAllergene' => 'Pirate'],
        'deleteAllergene.php' => ['idAllergene' => 13],
        'majMotDePasse.php' => ['motDePasseActuel' => 'x', 'nouveauMotDePasse' => 'piratepirate', 'confirmationMotDePasse' => 'piratepirate'],
    ];
}

// état de la base, pour vérifier que rien n'a bougé
function empreinteBase()
{
    return json_encode([
        BaseTest::lignes("SELECT * FROM repas ORDER BY ID_Repas"),
        BaseTest::lignes("SELECT * FROM commande ORDER BY ID_Commande"),
        BaseTest::lignes("SELECT * FROM allergene ORDER BY ID_Allergene"),
        BaseTest::lignes("SELECT * FROM administrateur"),
    ]);
}

test("R-44 · CA-17 · Sans connexion, chaque action du gérant répond 403 et ne change rien", function () {
    $avant = empreinteBase();
    $visiteur = client();
    $jeton = jetonDe($visiteur->get('index.php?connexion=1')); // même avec un jeton valide de client
    foreach (actionsReservees() as $script => $champs) {
        verifierStatut(403, $visiteur->post('php/BDD/' . $script, $champs + ['jeton' => $jeton]), "Action « " . $script . " » non bloquée");
    }
    verifierEgal($avant, empreinteBase(), "La base a été modifiée");
});

test("R-45 · CA-17 · Connecté mais sans le bon jeton (attaque CSRF) : 403", function () {
    $avant = empreinteBase();
    $gerant = gerantConnecte();
    foreach (actionsReservees() as $script => $champs) {
        verifierStatut(403, $gerant->post('php/BDD/' . $script, $champs + ['jeton' => str_repeat('0', 64)]), "Action « " . $script . " » acceptée sans jeton");
    }
    verifierEgal($avant, empreinteBase(), "La base a été modifiée");
});

test("R-46 · CA-17 · Les pages du gérant renvoient vers la connexion", function () {
    verifierRedirection('index.php?connexion=1', client()->get('gestionRepas.php'));
    verifierRedirection('index.php?connexion=1', client()->get('commandesDuJour.php'));
    verifierStatut(403, client()->get('php/BDD/nombreCommandes.php'));
});

// ============================================================
rubrique("CA-11 · Fiches repas");
// ============================================================

test("R-47 · CA-11 · Créer un repas (options sans doublon, allergènes), hors carte au départ", function () {
    $gerant = gerantConnecte();
    $reponse = actionGerant($gerant, 'enregistrementRepas.php', [
        'nom' => 'Cari poulet',
        'prix' => '8,50',
        'description' => 'Poulet en cari, riz et grains.',
        'options' => "Avec piment, Sans piment, Avec piment\nDoux",
        'allergenes' => [1, 7, 999],
    ]);
    verifierRedirection('gestionRepas.php', $reponse);

    $repas = BaseTest::lignes("SELECT * FROM repas WHERE Nom_Repas = 'Cari poulet'");
    verifierEgal(1, count($repas), "Le repas doit être enregistré une fois");
    verifierEgal('8.50', $repas[0]['Prix'], "Prix");
    verifierEgal(0, $repas[0]['Affiche_Carte'], "Un nouveau repas n'est pas encore à la carte");
    verifierEgal(1, $repas[0]['Disponible'], "Disponible");
    verifierEgal(['Avec piment', 'Sans piment', 'Doux'], array_column(BaseTest::lignes("SELECT Nom_Option FROM option_repas WHERE ID_Repas = ? ORDER BY ID_Option", [$repas[0]['ID_Repas']]), 'Nom_Option'), "Options");
    verifierEgal([1, 7], array_column(BaseTest::lignes("SELECT ID_Allergene FROM repas_allergene WHERE ID_Repas = ? ORDER BY ID_Allergene", [$repas[0]['ID_Repas']]), 'ID_Allergene'), "Allergènes (l'ID 999 inexistant est ignoré)");

    $page = $gerant->get('gestionRepas.php');
    verifierContient($page, 'a été enregistré');
    verifierContient($page, 'Cari poulet');
    verifierNeContientPas(client()->get('index.php'), 'Cari poulet', "Le nouveau repas ne doit pas encore être à la carte.");
});

test("R-48 · CA-11 · Mettre un repas à la carte avec « + », puis le retirer", function () {
    $gerant = gerantConnecte();
    verifierRedirection('gestionRepas.php', actionGerant($gerant, 'majAfficheCarte.php', ['idRepas' => 4, 'afficheCarte' => '1', 'retour' => 'gestion']));
    verifierContient($gerant->get('gestionRepas.php'), 'est à la carte du jour');
    verifierContient(client()->get('index.php'), 'Poulet persillade');

    verifierRedirection('index.php', actionGerant($gerant, 'majAfficheCarte.php', ['idRepas' => 4, 'afficheCarte' => '0'], 'index.php'));
    verifierNeContientPas(client()->get('index.php'), 'Poulet persillade');
    verifier((bool) preg_match('#Poulet persillade.*?Retiré#s', $gerant->get('gestionRepas.php')->corps), "Le repas doit apparaître « Retiré » dans la gestion.");
});

test("R-49 · CA-11 · Modifier un repas met la carte à jour immédiatement", function () {
    $gerant = gerantConnecte();
    verifierContient($gerant->get('gestionRepas.php?id=2'), 'value="Rougail saucisse"', "Le formulaire doit être prérempli.");

    $reponse = actionGerant($gerant, 'enregistrementRepas.php', [
        'idRepas' => 2, 'nom' => 'Rougail saucisse fumée', 'prix' => '9.5', 'description' => 'Nouvelle recette.',
        'options' => 'Avec piment, Sans piment', 'allergenes' => [12],
    ]);
    verifierRedirection('gestionRepas.php', $reponse);
    $carte = client()->get('index.php');
    verifierContient($carte, 'Rougail saucisse fumée');
    verifierContient($carte, '9,50 €');
    verifierContient($carte, 'Nouvelle recette.');
});

test("R-50 · CA-11 · Saisies invalides refusées avec un message", function () {
    $gerant = gerantConnecte();
    $reponse = actionGerant($gerant, 'enregistrementRepas.php', [
        'nom' => '', 'prix' => 'abc', 'description' => str_repeat('x', 256), 'options' => 'a,b,c,d,e,f,g',
    ]);
    verifierRedirection('gestionRepas.php', $reponse);
    $page = $gerant->suivre($reponse);
    foreach (['Indiquez le nom du plat.', 'Prix invalide', '255 caractères', '6 options au maximum'] as $message) {
        verifierContient($page, $message);
    }
    verifierEgal(5, BaseTest::valeur("SELECT COUNT(*) FROM repas"), "Aucun repas ne doit être ajouté");
});

test("R-51 · CA-11 · Modifier un repas qui n'existe plus", function () {
    $gerant = gerantConnecte();
    $page = $gerant->suivre(actionGerant($gerant, 'enregistrementRepas.php', ['idRepas' => 999, 'nom' => 'Fantôme', 'prix' => '1']));
    verifierContient($page, "Ce repas n&#039;existe plus.");
});

test("R-52 · CA-11 · Photo : une vraie image est enregistrée, puis effacée avec le repas", function () use ($racineProjet) {
    $gerant = gerantConnecte();
    $fichier = fichierPng();
    actionGerant($gerant, 'enregistrementRepas.php', [
        'nom' => 'Plat avec photo', 'prix' => '5', 'photo' => new CURLFile($fichier, 'image/png', 'photo.png'),
    ]);
    @unlink($fichier);

    $repas = BaseTest::lignes("SELECT ID_Repas, Image FROM repas WHERE Nom_Repas = 'Plat avec photo'")[0] ?? null;
    verifier($repas !== null, "Le repas n'a pas été enregistré.");
    verifier((bool) preg_match('#^images/repas/repas-[a-f0-9]{16}\.png$#', (string) $repas['Image']), "Nom de photo inattendu : " . $repas['Image']);
    verifier(is_file($racineProjet . '/' . $repas['Image']), "Le fichier de la photo n'existe pas.");

    actionGerant($gerant, 'deleteRepas.php', ['idRepas' => $repas['ID_Repas']]);
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM repas WHERE ID_Repas = ?", [$repas['ID_Repas']]), "Le repas doit être supprimé");
    clearstatcache(); // PHP garde en mémoire l'état des fichiers : on le relit vraiment
    verifier(!is_file($racineProjet . '/' . $repas['Image']), "La photo doit être effacée avec le repas.");
});

test("R-53 · CA-11 · Photo : un faux fichier image (texte, PHP) est refusé", function () {
    $gerant = gerantConnecte();
    foreach (['texte.jpg' => 'Ceci n\'est pas une image', 'pirate.png' => '<?php echo "piraté"; ?>'] as $nomFichier => $contenu) {
        $fichier = fichierTexte($contenu);
        $page = $gerant->suivre(actionGerant($gerant, 'enregistrementRepas.php', [
            'nom' => 'Plat piégé', 'prix' => '5', 'photo' => new CURLFile($fichier, 'image/jpeg', $nomFichier),
        ]));
        @unlink($fichier);
        verifierContient($page, "n&#039;est pas une photo", "Le fichier « " . $nomFichier . " » n'est pas refusé.");
    }
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM repas WHERE Nom_Repas = 'Plat piégé'"), "Aucun repas ne doit être ajouté");
});

test("R-54 · CA-11 · Supprimer un repas garde les commandes déjà passées", function () {
    // sans photo : la vraie photo du projet (images/repas/cari-camarons.webp) ne doit pas être effacée
    BaseTest::executer("UPDATE repas SET Image = NULL WHERE ID_Repas = 1");
    $gerant = gerantConnecte();
    verifierRedirection('gestionRepas.php', actionGerant($gerant, 'deleteRepas.php', ['idRepas' => 1]));
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM repas WHERE ID_Repas = 1"), "Le repas doit être supprimé");
    verifierEgal('Cari camarons', BaseTest::valeur("SELECT Nom_Repas FROM ligne_commande WHERE ID_Commande = 1 ORDER BY ID_Ligne LIMIT 1"), "La commande garde le nom du plat");
    verifierContient($gerant->get('gestionRepas.php'), 'a été supprimé');
});

// ============================================================
rubrique("CA-12 · Disponibilité d'un plat");
// ============================================================

test("R-55 · CA-12 · Passer un plat en indisponible le bloque aussitôt", function () {
    $gerant = gerantConnecte();
    verifierRedirection('index.php', actionGerant($gerant, 'majDisponibilite.php', ['idRepas' => 1, 'disponible' => '0'], 'index.php'));
    $carte = client()->get('index.php');
    verifier((bool) preg_match('#id="repas-1".*?Indisponible#s', $carte->corps), "Le cari camarons doit être affiché « Indisponible ».");

    $client = client();
    verifierContient($client->suivre(commander($client, [[1, 'Sans piment', 1]])), 'vient d&#039;être épuisé');
});

test("R-56 · CA-12 · Remettre un plat disponible depuis la gestion", function () {
    $gerant = gerantConnecte();
    verifierRedirection('gestionRepas.php', actionGerant($gerant, 'majDisponibilite.php', ['idRepas' => 3, 'disponible' => '1', 'retour' => 'gestion']));
    verifier(isset(donneesCarte(client()->get('index.php'))[3]), "Le cari crevettes doit pouvoir être choisi.");
    verifierRedirection('confirmation.php', commander(client(), [[3, 'Avec piment', 1]]));
});

test("R-57 · CA-12 · Valeurs invalides refusées (400)", function () {
    $gerant = gerantConnecte();
    verifierStatut(400, actionGerant($gerant, 'majDisponibilite.php', ['idRepas' => 1, 'disponible' => '2']));
    verifierStatut(400, actionGerant($gerant, 'majAfficheCarte.php', ['idRepas' => 'abc', 'afficheCarte' => '1']));
});

// ============================================================
rubrique("Allergènes");
// ============================================================

test("R-58 · CA-11 · Ajouter un allergène (première lettre en majuscule)", function () {
    $gerant = gerantConnecte();
    $page = $gerant->suivre(actionGerant($gerant, 'insertionAllergene.php', ['nomAllergene' => 'kiwi']));
    verifierContient($page, 'a été ajouté');
    verifierEgal(1, BaseTest::valeur("SELECT COUNT(*) FROM allergene WHERE Nom_Allergene = 'Kiwi'"), "Allergène « Kiwi »");
});

test("R-59 · CA-11 · Un allergène en double ou vide est refusé", function () {
    $gerant = gerantConnecte();
    verifierContient($gerant->suivre(actionGerant($gerant, 'insertionAllergene.php', ['nomAllergene' => 'Gluten'])), 'existe déjà');
    verifierContient($gerant->suivre(actionGerant($gerant, 'insertionAllergene.php', ['nomAllergene' => '   '])), "Indiquez un nom d&#039;allergène");
    verifierEgal(14, BaseTest::valeur("SELECT COUNT(*) FROM allergene"), "Toujours 14 allergènes");
});

test("R-60 · CA-11 · Supprimer un allergène : refusé s'il est utilisé par un repas", function () {
    $gerant = gerantConnecte();
    verifierContient($gerant->suivre(actionGerant($gerant, 'deleteAllergene.php', ['idAllergene' => 2])), 'utilisé par un repas');
    verifierEgal(1, BaseTest::valeur("SELECT COUNT(*) FROM allergene WHERE ID_Allergene = 2"), "Crustacés doit rester");

    verifierContient($gerant->suivre(actionGerant($gerant, 'deleteAllergene.php', ['idAllergene' => 13])), 'a été supprimé');
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM allergene WHERE ID_Allergene = 13"), "Lupin doit être supprimé");

    verifierContient($gerant->suivre(actionGerant($gerant, 'deleteAllergene.php', ['idAllergene' => ''])), "Choisissez l&#039;allergène");
});

// ============================================================
rubrique("CA-13 et CA-14 · Commandes du jour");
// ============================================================

test("R-61 · CA-13 · Les commandes du jour s'affichent avec client, téléphone et plats", function () {
    $page = gerantConnecte()->get('commandesDuJour.php');
    verifierStatut(200, $page);
    verifierContient($page, 'Jean-Charles Hoarau');
    verifierContient($page, 'href="tel:0692123456"');
    verifierContient($page, '<strong>2 ×</strong> Cari camarons');
    verifierContient($page, 'Total : <strong>31,00 €</strong>');
});

test("R-62 · CA-13 · Une nouvelle commande apparaît (compteur JSON pour l'alerte)", function () {
    $gerant = gerantConnecte();
    verifierEgal(['nombre' => 2, 'dernierId' => 2], json_decode($gerant->get('php/BDD/nombreCommandes.php')->corps, true), "Compteur avant");

    commander(client(), [[2, 'Avec piment', 3]]);
    verifierEgal(['nombre' => 3, 'dernierId' => 3], json_decode($gerant->get('php/BDD/nombreCommandes.php')->corps, true), "Compteur après");
    verifierContient($gerant->get('commandesDuJour.php'), 'Marie-Josée Payet');
});

test("R-63 · CA-13 · Les commandes des jours précédents ne s'affichent pas", function () {
    BaseTest::executer("UPDATE commande SET Date_Commande = NOW() - INTERVAL 1 DAY WHERE ID_Commande = 2");
    $page = gerantConnecte()->get('commandesDuJour.php');
    verifierNeContientPas($page, 'Mylène Grondin');
    verifierContient($page, 'Jean-Charles Hoarau');
});

test("R-64 · CA-14 · Marquer une commande « Retirée » puis « Non retirée »", function () {
    $gerant = gerantConnecte();
    verifierRedirection('commandesDuJour.php', actionGerant($gerant, 'majStatutCommande.php', ['idCommande' => 1, 'statut' => 'retiree'], 'commandesDuJour.php'));
    verifierEgal('retiree', BaseTest::valeur("SELECT Statut FROM commande WHERE ID_Commande = 1"), "Statut");
    actionGerant($gerant, 'majStatutCommande.php', ['idCommande' => 1, 'statut' => 'non_retiree'], 'commandesDuJour.php');
    verifierEgal('non_retiree', BaseTest::valeur("SELECT Statut FROM commande WHERE ID_Commande = 1"), "Statut");
    verifierStatut(400, actionGerant($gerant, 'majStatutCommande.php', ['idCommande' => 1, 'statut' => 'livree'], 'commandesDuJour.php'));
});

test("R-65 · CA-14 · Supprimer une commande, puis toutes", function () {
    $gerant = gerantConnecte();
    $page = $gerant->suivre(actionGerant($gerant, 'deleteCommande.php', ['idCommande' => 1], 'commandesDuJour.php'));
    verifierContient($page, 'Commande n° 1 supprimée.');
    verifierEgal(1, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Une commande restante");
    verifierEgal(1, BaseTest::valeur("SELECT COUNT(*) FROM ligne_commande"), "Les lignes partent avec la commande");

    $page = $gerant->suivre(actionGerant($gerant, 'deleteCommande.php', ['toutes' => '1'], 'commandesDuJour.php'));
    verifierContient($page, '1 commande supprimée.');
    verifierEgal(0, BaseTest::valeur("SELECT COUNT(*) FROM commande"), "Plus aucune commande");
});

// ============================================================
rubrique("Mot de passe du gérant");
// ============================================================

test("R-66 · Changement refusé : mot de passe actuel faux, trop court, différent ou identique", function () {
    $gerant = gerantConnecte();
    $cas = [
        'Le mot de passe actuel est incorrect.' => ['mauvais', 'NouveauMotDePasse1', 'NouveauMotDePasse1'],
        'au moins 10 caractères' => [MOT_DE_PASSE_PROVISOIRE, 'court', 'court'],
        'trop long' => [MOT_DE_PASSE_PROVISOIRE, str_repeat('a', 73), str_repeat('a', 73)],
        'ne sont pas identiques' => [MOT_DE_PASSE_PROVISOIRE, 'NouveauMotDePasse1', 'NouveauMotDePasse2'],
        "doit être différent de l&#039;actuel" => [MOT_DE_PASSE_PROVISOIRE, MOT_DE_PASSE_PROVISOIRE, MOT_DE_PASSE_PROVISOIRE],
    ];
    $hachageAvant = BaseTest::valeur("SELECT Mot_De_Passe FROM administrateur");
    foreach ($cas as $message => [$actuel, $nouveau, $confirmation]) {
        $page = $gerant->suivre(actionGerant($gerant, 'majMotDePasse.php', [
            'motDePasseActuel' => $actuel, 'nouveauMotDePasse' => $nouveau, 'confirmationMotDePasse' => $confirmation,
        ]));
        verifierContient($page, $message);
    }
    verifierEgal($hachageAvant, BaseTest::valeur("SELECT Mot_De_Passe FROM administrateur"), "Le mot de passe ne doit pas changer");
});

test("R-67 · Changement réussi : l'ancien mot de passe ne marche plus, le nouveau oui", function () {
    $gerant = gerantConnecte();
    $nouveau = 'Test-Regression-' . bin2hex(random_bytes(4));
    $page = $gerant->suivre(actionGerant($gerant, 'majMotDePasse.php', [
        'motDePasseActuel' => MOT_DE_PASSE_PROVISOIRE, 'nouveauMotDePasse' => $nouveau, 'confirmationMotDePasse' => $nouveau,
    ]));
    verifierContient($page, 'Votre mot de passe a été changé');
    verifierContient($gerant->get('index.php'), 'Mode administrateur', "Le gérant doit rester connecté.");
    verifier(str_starts_with((string) BaseTest::valeur("SELECT Mot_De_Passe FROM administrateur"), '$2y$'), "Le mot de passe doit être haché en base.");

    $ancien = client();
    $jeton = jetonDe($ancien->get('index.php?connexion=1'));
    verifierRedirection('index.php?connexion=1', $ancien->post('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => MOT_DE_PASSE_PROVISOIRE]), "L'ancien mot de passe ne doit plus marcher");

    $nouvelle = client();
    $jeton = jetonDe($nouvelle->get('index.php?connexion=1'));
    verifierRedirection('index.php', $nouvelle->post('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => $nouveau]), "Le nouveau mot de passe doit marcher");
});

// ------------------------------------------------------------
// Lancement
// ------------------------------------------------------------

echo "\n" . couleur('1', "Tests de régression · Snack Ti Payet") . "\n";
echo "Site : " . Navigateur::$racineSite . "   Base de test : " . BaseTest::$nom . "\n";

// le site répond-il ?
try {
    $accueil = client()->get('index.php');
    verifierStatut(200, $accueil, "La page d'accueil ne répond pas");
} catch (EchecTest $e) {
    fwrite(STDERR, "\n" . couleur('31', $e->getMessage()) . "\nVérifiez qu'Apache est démarré, ou donnez l'adresse avec --url=...\n");
    exit(2);
}

$debut = microtime(true);
$resultats = ['reussi' => 0, 'echec' => 0, 'ignore' => 0];
$echecs = [];
$rubriqueAffichee = '';

foreach ($tests as $unTest) {
    if ($filtre !== null && stripos($unTest['rubrique'] . ' ' . $unTest['nom'], $filtre) === false) {
        continue;
    }
    if ($unTest['rubrique'] !== $rubriqueAffichee) {
        $rubriqueAffichee = $unTest['rubrique'];
        echo "\n" . couleur('1;36', $rubriqueAffichee) . "\n";
    }

    // chaque test repart d'une base neuve
    BaseTest::remettreAZero();

    $debutTest = microtime(true);
    try {
        ($unTest['fonction'])();
        $resultats['reussi']++;
        $dureeTest = microtime(true) - $debutTest;
        // un test lent est signalé (plus de 3 secondes)
        echo "  " . couleur('32', "✔") . " " . $unTest['nom'] . ($dureeTest > 3 ? couleur('33', " (" . number_format($dureeTest, 1, ',', '') . " s)") : '') . "\n";
    } catch (TestIgnore $e) {
        $resultats['ignore']++;
        echo "  " . couleur('33', "–") . " " . $unTest['nom'] . couleur('33', " (ignoré : " . $e->getMessage() . ")") . "\n";
    } catch (Throwable $e) {
        $resultats['echec']++;
        $message = $e instanceof EchecTest ? $e->getMessage() : get_class($e) . " : " . $e->getMessage() . " (" . basename($e->getFile()) . ":" . $e->getLine() . ")";
        $echecs[] = $unTest['nom'];
        echo "  " . couleur('31', "✘ " . $unTest['nom']) . "\n";
        echo "      " . couleur('31', $message) . "\n";
    }
}

$total = array_sum($resultats);
$duree = number_format(microtime(true) - $debut, 1, ',', ' ');

echo "\n" . str_repeat('─', 60) . "\n";
if ($total === 0) {
    echo couleur('33', "Aucun test ne correspond au filtre « " . $filtre . " ».") . "\n";
    exit(1);
}
$bilan = $resultats['reussi'] . " réussi(s), " . $resultats['echec'] . " en échec" . ($resultats['ignore'] ? ", " . $resultats['ignore'] . " ignoré(s)" : '') . " sur " . $total . " · " . $duree . " s";

if ($resultats['echec'] === 0) {
    echo couleur('1;32', "TOUT EST BON · " . $bilan) . "\n\n";
    exit(0);
}
echo couleur('1;31', "ÉCHEC · " . $bilan) . "\n";
echo "Tests à corriger :\n";
foreach ($echecs as $nom) {
    echo "  - " . $nom . "\n";
}
echo "\n";
exit(1);
