<?php
// Outils de sécurité (méthodes statiques, voir docs/07-modelisation.md)

class Securite
{
    // Fonction qui démarre la session avec des cookies protégés
    // À appeler en haut de chaque page qui utilise $_SESSION, avant tout affichage.
    public static function demarrerSession()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // le cookie n'est envoyé qu'en HTTPS quand le site est en HTTPS (InfinityFree),
        // sinon il ne marcherait pas sur XAMPP (http://localhost)
        // InfinityFree passe par un serveur intermédiaire : HTTPS peut n'être signalé
        // que par l'en-tête X-Forwarded-Proto (au pire, cookie non envoyé : sans danger)
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        // mode strict : PHP refuse un identifiant de session inventé par un visiteur
        // (empêche d'imposer à quelqu'un une session préparée à l'avance)
        ini_set('session.use_strict_mode', '1');

        session_name('SnackTiPayet');
        session_set_cookie_params([
            'lifetime' => 0,          // supprimé à la fermeture du navigateur
            'path' => '/',
            'secure' => $https,
            'httponly' => true,       // illisible par JavaScript
            'samesite' => 'Strict',   // pas envoyé depuis un autre site (anti-CSRF)
        ]);
        session_start();
    }

    // Fonction qui donne le jeton anti-CSRF de la session (créé la première fois)
    public static function genererJeton()
    {
        if (empty($_SESSION['jeton'])) {
            $_SESSION['jeton'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['jeton'];
    }

    // Fonction qui écrit le champ caché du jeton, à mettre dans chaque formulaire POST
    public static function champJeton()
    {
        return '<input type="hidden" name="jeton" value="' . self::genererJeton() . '">';
    }

    // Fonction qui vérifie le jeton envoyé par le formulaire
    // hash_equals compare en temps constant (ne laisse pas deviner le jeton)
    public static function verifierJeton($jeton)
    {
        return !empty($_SESSION['jeton']) && is_string($jeton) && hash_equals($_SESSION['jeton'], $jeton);
    }

    // ------------------------------------------------------------
    // Mode administrateur
    // ------------------------------------------------------------

    // déconnexion automatique après 2 heures sans aucune action du gérant
    const DUREE_INACTIVITE_ADMIN = 2 * 60 * 60;

    // Fonction qui passe la session en mode administrateur (après le bon mot de passe)
    public static function connecterAdmin($idAdmin)
    {
        // nouvel identifiant de session : un identifiant volé avant la connexion ne sert à rien
        session_regenerate_id(true);
        $_SESSION['Role'] = 'admin';
        $_SESSION['ID_Admin'] = $idAdmin;
        $_SESSION['DerniereActivite'] = time();
        // nouveau jeton CSRF pour la session administrateur
        $_SESSION['jeton'] = bin2hex(random_bytes(32));
    }

    // Fonction qui quitte le mode administrateur (le panier du navigateur n'est pas touché)
    public static function deconnecterAdmin()
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    // Fonction qui dit si la session en cours est celle du gérant
    // (et le déconnecte s'il est resté inactif trop longtemps)
    public static function estAdmin()
    {
        if (($_SESSION['Role'] ?? '') !== 'admin') {
            return false;
        }
        if (time() - ($_SESSION['DerniereActivite'] ?? 0) > self::DUREE_INACTIVITE_ADMIN) {
            self::deconnecterAdmin();
            return false;
        }
        $_SESSION['DerniereActivite'] = time();
        return true;
    }

    // Fonction à mettre en haut de CHAQUE script réservé au gérant :
    // arrête tout avec une erreur 403 si la session n'est pas administrateur
    // ou si le jeton CSRF est absent / faux (formulaire venant d'un autre site).
    public static function exigerAdmin()
    {
        if (!self::estAdmin() || !self::verifierJeton($_POST['jeton'] ?? '')) {
            http_response_code(403);
            exit("Accès refusé.");
        }
    }

    // Fonction à mettre en haut de chaque PAGE réservée au gérant (gestionRepas.php...) :
    // sans session administrateur, renvoie vers la carte avec la fenêtre de connexion
    public static function exigerPageAdmin()
    {
        if (!self::estAdmin()) {
            header("Location: index.php?connexion=1");
            exit;
        }
    }

    // Fonction qui garde un message pour la prochaine page du gérant (« Repas enregistré »...)
    //   $type : 'succes' ou 'erreur'
    public static function messageAdmin($type, $texte)
    {
        $_SESSION['messageAdmin'] = ['type' => $type, 'texte' => $texte];
    }

    // Fonction qui écrit le message gardé (une seule fois) ; rien s'il n'y en a pas
    public static function afficherMessageAdmin()
    {
        $message = $_SESSION['messageAdmin'] ?? null;
        unset($_SESSION['messageAdmin']);

        if (!$message) {
            return '';
        }
        $classe = $message['type'] === 'succes' ? 'alerteSucces' : 'alerteErreur';
        $role = $message['type'] === 'succes' ? 'status' : 'alert';
        return '<p class="' . $classe . '" role="' . $role . '">' . self::echapper($message['texte']) . '</p>';
    }

    // Fonction à utiliser pour TOUT texte venant de la base ou du client affiché dans la page
    public static function echapper($texte)
    {
        return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
    }
}
