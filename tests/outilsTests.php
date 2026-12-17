<?php
// Outils des tests de régression : mini-navigateur, base de test et vérifications.
// Les tests eux-mêmes sont dans tests/regression.php (voir docs/07-cahier-de-recette.md).

// ============================================================
// Résultats d'un test
// ============================================================

// une vérification ratée arrête le test en cours (il est compté « ÉCHEC »)
class EchecTest extends Exception
{
}

// test impossible à lancer ici (outil absent...) : compté « IGNORÉ », pas en échec
class TestIgnore extends Exception
{
}

// ============================================================
// Réponse HTTP reçue par le mini-navigateur
// ============================================================

class Reponse
{
    public $statut;       // 200, 302, 403, 404...
    public $entetes = []; // nom en minuscules => valeur (la dernière reçue)
    public $cookies = []; // lignes « Set-Cookie » complètes
    public $corps = '';   // HTML ou JSON
    public $adresse;      // adresse demandée

    // Fonction qui donne la page vers laquelle on est redirigé, relative à la racine du site
    // ex. « Location: ../../panier.php#formulaireCommande » -> « panier.php »
    //   $garderRequete : true pour garder « ?connexion=1 »
    public function redirection($garderRequete = true)
    {
        if (!isset($this->entetes['location'])) {
            return null;
        }
        $absolue = Navigateur::resoudre($this->adresse, $this->entetes['location']);
        $relative = substr($absolue, strlen(Navigateur::$racineSite));
        $relative = explode('#', $relative)[0];
        return $garderRequete ? $relative : explode('?', $relative)[0];
    }
}

// ============================================================
// Mini-navigateur : garde ses cookies (sa session) comme un vrai navigateur
// ============================================================

class Navigateur
{
    public static $racineSite; // ex. http://localhost/ProjetSnackCommandeDeRepas/
    public static $jetonTest;  // jeton du mode test (voir php/ModeTest.php)

    // créneau imposé au site : 'midi', 'soir', 'ferme', ou null pour l'heure réelle
    public $creneau = 'midi';
    // false : le navigateur n'envoie pas le jeton du mode test (requête « normale »)
    public $modeTest = true;

    private $cookies = [];

    // Fonction qui demande une page
    public function get($chemin)
    {
        return $this->requete('GET', $chemin, null);
    }

    // Fonction qui envoie un formulaire
    //   $champs : ['nom' => 'Hoarau', 'allergenes' => [2, 7], 'photo' => new CURLFile(...)]
    public function post($chemin, $champs = [])
    {
        return $this->requete('POST', $chemin, $champs);
    }

    // Fonction qui suit une redirection (302) et renvoie la page d'arrivée
    public function suivre(Reponse $reponse)
    {
        $page = $reponse->redirection();
        if ($page === null) {
            throw new EchecTest("Une redirection était attendue (statut reçu : " . $reponse->statut . ").");
        }
        return $this->get($page);
    }

    // Fonction qui envoie un formulaire puis suit la redirection
    public function postEtSuivre($chemin, $champs = [])
    {
        return $this->suivre($this->post($chemin, $champs));
    }

    // Fonction qui donne la valeur d'un cookie (ex. l'identifiant de session)
    public function cookie($nom)
    {
        return $this->cookies[$nom] ?? null;
    }

    // Fonction qui impose un cookie (ex. un identifiant de session inventé)
    public function imposerCookie($nom, $valeur)
    {
        $this->cookies[$nom] = $valeur;
    }

    private function requete($methode, $chemin, $champs)
    {
        $adresse = self::$racineSite . ltrim($chemin, '/');
        $entetes = [];

        if ($this->modeTest) {
            $entetes[] = 'X-Test-Regression: ' . self::$jetonTest;
            if ($this->creneau !== null) {
                $entetes[] = 'X-Test-Creneau: ' . $this->creneau;
            }
        }
        if ($this->cookies) {
            $paires = [];
            foreach ($this->cookies as $nom => $valeur) {
                $paires[] = $nom . '=' . $valeur;
            }
            $entetes[] = 'Cookie: ' . implode('; ', $paires);
        }

        $curl = curl_init($adresse);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $entetes,
        ]);
        if ($methode === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, self::preparerChamps($champs));
        }

        $brut = curl_exec($curl);
        if ($brut === false) {
            $erreur = curl_error($curl);
            throw new EchecTest("Le site ne répond pas (" . $adresse . ") : " . $erreur . ". Apache est-il démarré ?");
        }
        $tailleEntetes = curl_getinfo($curl, CURLINFO_HEADER_SIZE);

        $reponse = new Reponse();
        $reponse->adresse = $adresse;
        $reponse->statut = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $reponse->corps = substr($brut, $tailleEntetes);

        foreach (preg_split('/\r?\n/', substr($brut, 0, $tailleEntetes)) as $ligne) {
            if (!str_contains($ligne, ':')) {
                continue;
            }
            [$nom, $valeur] = array_map('trim', explode(':', $ligne, 2));
            $nom = strtolower($nom);
            $reponse->entetes[$nom] = $valeur;

            if ($nom === 'set-cookie') {
                $reponse->cookies[] = $valeur;
                $this->retenirCookie($valeur);
            }
        }
        return $reponse;
    }

    // garde (ou oublie) un cookie reçu, comme le ferait un navigateur
    private function retenirCookie($ligne)
    {
        [$paire] = explode(';', $ligne, 2);
        [$nom, $valeur] = array_pad(explode('=', $paire, 2), 2, '');
        $nom = trim($nom);

        if ($valeur === '' || $valeur === 'deleted' || preg_match('/max-age=0|expires=Thu, 01[- ]Jan[- ]1970/i', $ligne)) {
            unset($this->cookies[$nom]);
        } else {
            $this->cookies[$nom] = $valeur;
        }
    }

    // tableaux (allergenes[]) et fichiers (CURLFile) mis au format attendu par curl
    private static function preparerChamps($champs)
    {
        $avecFichier = false;
        array_walk_recursive($champs, function ($valeur) use (&$avecFichier) {
            if ($valeur instanceof CURLFile) {
                $avecFichier = true;
            }
        });
        if (!$avecFichier) {
            return http_build_query($champs);
        }

        // envoi « multipart » : chaque case d'un tableau devient « allergenes[0] »
        $aplati = [];
        foreach ($champs as $nom => $valeur) {
            if (is_array($valeur)) {
                foreach (array_values($valeur) as $index => $uneValeur) {
                    $aplati[$nom . '[' . $index . ']'] = (string) $uneValeur;
                }
            } else {
                $aplati[$nom] = $valeur instanceof CURLFile ? $valeur : (string) $valeur;
            }
        }
        return $aplati;
    }

    // Fonction qui transforme une adresse relative (« ../../index.php ») en adresse complète
    public static function resoudre($adresseDepart, $cible)
    {
        if (preg_match('#^https?://#i', $cible)) {
            return $cible;
        }
        $morceaux = parse_url($adresseDepart);
        $origine = $morceaux['scheme'] . '://' . $morceaux['host'] . (isset($morceaux['port']) ? ':' . $morceaux['port'] : '');

        $chemin = str_starts_with($cible, '/')
            ? $cible
            : preg_replace('#/[^/]*$#', '/', $morceaux['path'] ?? '/') . $cible;

        // on garde ?… et #… de côté le temps de nettoyer les « ../ »
        $suite = '';
        if (preg_match('/[?#]/', $chemin, $trouve, PREG_OFFSET_CAPTURE)) {
            $suite = substr($chemin, $trouve[0][1]);
            $chemin = substr($chemin, 0, $trouve[0][1]);
        }
        $propre = [];
        foreach (explode('/', $chemin) as $segment) {
            if ($segment === '..') {
                array_pop($propre);
            } elseif ($segment !== '.') {
                $propre[] = $segment;
            }
        }
        return $origine . implode('/', $propre) . $suite;
    }
}

// ============================================================
// Base de test
// ============================================================

class BaseTest
{
    public static $pdo;          // connexion à la base de test
    public static $nom;          // ex. snack_ti_payet_test
    public static $scriptSql;    // contenu de script/SQL/snack_ti_payet.sql

    // Fonction qui crée la base de test (vide) puis la remplit avec le script SQL du projet
    public static function creer()
    {
        $serveur = new PDO("mysql:host=" . BDD_HOTE . ";charset=utf8mb4", BDD_UTILISATEUR, BDD_MOT_DE_PASSE, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $serveur->exec("DROP DATABASE IF EXISTS `" . self::$nom . "`");
        $serveur->exec("CREATE DATABASE `" . self::$nom . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

        self::$pdo = new PDO("mysql:host=" . BDD_HOTE . ";dbname=" . self::$nom . ";charset=utf8mb4", BDD_UTILISATEUR, BDD_MOT_DE_PASSE, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        self::$pdo->exec("SET time_zone = '" . DECALAGE_HORAIRE_SQL . "'");
        self::remettreAZero();
    }

    // Fonction qui remet la base de test dans son état de départ (avant CHAQUE test)
    public static function remettreAZero()
    {
        $requete = self::$pdo->query(self::$scriptSql);
        // plusieurs requêtes d'un coup : on les parcourt toutes pour voir les erreurs
        do {
        } while ($requete->nextRowset());
        $requete->closeCursor();

        // Le hachage du mot de passe est volontairement lent (contre les pirates) :
        // dans la base de test seulement, on le hache « léger » pour accélérer les connexions.
        static $hachageLeger = null;
        $hachageLeger ??= password_hash(MOT_DE_PASSE_PROVISOIRE, PASSWORD_BCRYPT, ['cost' => 4]);
        self::executer("UPDATE administrateur SET Mot_De_Passe = ?", [$hachageLeger]);
    }

    // Fonction qui supprime la base de test (fin des tests)
    public static function supprimer()
    {
        if (self::$pdo) {
            self::$pdo->exec("DROP DATABASE IF EXISTS `" . self::$nom . "`");
            self::$pdo = null;
        }
    }

    // Fonction qui lance une requête et renvoie toutes les lignes
    public static function lignes($requete, $valeurs = [])
    {
        $requete_preparee = self::$pdo->prepare($requete);
        $requete_preparee->execute($valeurs);
        return $requete_preparee->fetchAll();
    }

    // Fonction qui lance une requête et renvoie la première colonne de la première ligne
    public static function valeur($requete, $valeurs = [])
    {
        $requete_preparee = self::$pdo->prepare($requete);
        $requete_preparee->execute($valeurs);
        return $requete_preparee->fetchColumn();
    }

    // Fonction qui modifie la base (INSERT, UPDATE...)
    public static function executer($requete, $valeurs = [])
    {
        $requete_preparee = self::$pdo->prepare($requete);
        $requete_preparee->execute($valeurs);
        return $requete_preparee->rowCount();
    }
}

// ============================================================
// Vérifications (assertions)
// ============================================================

function verifier($condition, $message)
{
    if (!$condition) {
        throw new EchecTest($message);
    }
}

function verifierEgal($attendu, $obtenu, $message)
{
    if ($attendu != $obtenu) {
        throw new EchecTest($message . " (attendu : " . var_export($attendu, true) . ", obtenu : " . var_export($obtenu, true) . ")");
    }
}

function verifierStatut($attendu, Reponse $reponse, $message = "Statut HTTP inattendu")
{
    if ($reponse->statut !== $attendu) {
        throw new EchecTest($message . " pour " . $reponse->adresse . " (attendu : " . $attendu . ", obtenu : " . $reponse->statut . ")");
    }
}

function verifierContient(Reponse|string $page, $morceau, $message = null)
{
    $texte = $page instanceof Reponse ? $page->corps : $page;
    if (!str_contains($texte, $morceau)) {
        throw new EchecTest($message ?? "La page devrait contenir « " . $morceau . " ».");
    }
}

function verifierNeContientPas(Reponse|string $page, $morceau, $message = null)
{
    $texte = $page instanceof Reponse ? $page->corps : $page;
    if (str_contains($texte, $morceau)) {
        throw new EchecTest($message ?? "La page ne devrait pas contenir « " . $morceau . " ».");
    }
}

// vérifie une redirection vers une page du site (ex. « confirmation.php »)
function verifierRedirection($pageAttendue, Reponse $reponse, $message = "Mauvaise redirection")
{
    $obtenue = $reponse->redirection(str_contains($pageAttendue, '?'));
    if ($reponse->statut !== 302 || $obtenue !== $pageAttendue) {
        throw new EchecTest($message . " (attendu : 302 vers « " . $pageAttendue . " », obtenu : " . $reponse->statut . " vers « " . ($obtenue ?? 'aucune') . " »).");
    }
}

// ============================================================
// Raccourcis pour écrire les tests
// ============================================================

// Fonction qui lit le jeton anti-CSRF d'une page (champ caché « jeton »)
function jetonDe(Reponse $page)
{
    if (!preg_match('/name="jeton" value="([a-f0-9]{64})"/', $page->corps, $trouve)) {
        throw new EchecTest("Pas de jeton anti-CSRF dans la page " . $page->adresse . ".");
    }
    return $trouve[1];
}

// Fonction qui donne un navigateur de client (créneau du midi ouvert)
function client($creneau = 'midi')
{
    $navigateur = new Navigateur();
    $navigateur->creneau = $creneau;
    return $navigateur;
}

// Fonction qui donne un navigateur déjà connecté en mode administrateur
function gerantConnecte()
{
    $navigateur = client();
    $jeton = jetonDe($navigateur->get('index.php?connexion=1'));
    $reponse = $navigateur->post('php/BDD/connexionAdmin.php', ['jeton' => $jeton, 'motDePasse' => MOT_DE_PASSE_PROVISOIRE]);
    verifierRedirection('index.php', $reponse, "La connexion du gérant a échoué");
    return $navigateur;
}

// Fonction qui envoie une action du gérant avec le bon jeton (lu sur $pageJeton)
function actionGerant(Navigateur $gerant, $script, $champs, $pageJeton = 'gestionRepas.php')
{
    $champs['jeton'] = jetonDe($gerant->get($pageJeton));
    return $gerant->post('php/BDD/' . $script, $champs);
}

// Fonction qui passe une commande comme le fait panier.php
//   $panier : [[idRepas, option, quantite], ...]
//   $champs : pour remplacer nom, prenom, telephone, siteWeb, jeton...
function commander(Navigateur $client, $panier, $champs = [])
{
    $lignes = [];
    foreach ($panier as [$idRepas, $option, $quantite]) {
        $lignes[] = ['idRepas' => $idRepas, 'option' => $option, 'quantite' => $quantite];
    }
    // le jeton est lu sur le panier ; hors créneau le panier n'a pas de formulaire,
    // on le lit alors sur la carte (même session, même jeton)
    if (!isset($champs['jeton'])) {
        $panierPage = $client->get('panier.php');
        $champs['jeton'] = str_contains($panierPage->corps, 'name="jeton"') ? jetonDe($panierPage) : jetonDe($client->get('index.php?connexion=1'));
    }
    $formulaire = $champs + [
        'nom' => 'Payet',
        'prenom' => 'Marie-Josée',
        'telephone' => '0692 11 22 33',
        'siteWeb' => '',
        'panier' => json_encode($lignes),
    ];
    return $client->post('php/BDD/insertionCommande.php', $formulaire);
}

// Fonction qui donne les données de la carte lues par carte.js (JSON caché dans index.php)
function donneesCarte(Reponse $index)
{
    if (!preg_match('#<script id="donneesCarte" type="application/json">(.*?)</script>#s', $index->corps, $trouve)) {
        throw new EchecTest("Les données de la carte (donneesCarte) sont absentes de index.php.");
    }
    return json_decode($trouve[1], true);
}

// Fonction qui crée un vrai petit fichier image PNG (1 × 1 pixel) pour tester l'envoi de photo
function fichierPng()
{
    $chemin = sys_get_temp_dir() . '/snack-test-' . bin2hex(random_bytes(4)) . '.png';
    file_put_contents($chemin, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    return $chemin;
}

// Fonction qui crée un fichier texte (déguisé en image) pour tester les refus
function fichierTexte($contenu)
{
    $chemin = sys_get_temp_dir() . '/snack-test-' . bin2hex(random_bytes(4)) . '.txt';
    file_put_contents($chemin, $contenu);
    return $chemin;
}
