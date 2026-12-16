<?php
// Outils de sécurité (méthodes statiques, voir docs/07-modelisation.md)
// Le mode administrateur (estAdmin, exigerAdmin) sera ajouté avec la connexion du gérant.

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
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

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

    // Fonction à utiliser pour TOUT texte venant de la base ou du client affiché dans la page
    public static function echapper($texte)
    {
        return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
    }
}
