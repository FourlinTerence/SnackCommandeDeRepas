<?php
// Mode test (méthodes statiques) : utilisé UNIQUEMENT par les tests de régression
// (tests/regression.php, voir docs/07-cahier-de-recette.md).
//
// Pendant les tests, chaque requête envoyée par le script porte l'en-tête
// « X-Test-Regression » avec un jeton aléatoire, écrit dans tests/.jeton-test
// le temps des tests. Si le jeton correspond :
//   - le site utilise la base de test (BDD_NOM suivi de « _test »), jamais la vraie ;
//   - l'en-tête « X-Test-Creneau » (midi, soir ou ferme) remplace l'heure réelle.
//
// Sécurité : rien de tout cela ne marche en ligne (MODE_DEVELOPPEMENT vaut false,
// et le dossier tests/ n'est pas envoyé sur le serveur).
require_once __DIR__ . '/BDD/config.php';

class ModeTest
{
    // fichier créé par tests/regression.php au début des tests, effacé à la fin
    const FICHIER_JETON = __DIR__ . '/../tests/.jeton-test';

    // Fonction qui dit si la requête en cours vient des tests de régression
    public static function actif()
    {
        static $actif = null;

        if ($actif === null) {
            $jetonRecu = $_SERVER['HTTP_X_TEST_REGRESSION'] ?? '';
            $actif = MODE_DEVELOPPEMENT
                && is_string($jetonRecu) && strlen($jetonRecu) >= 32
                && is_file(self::FICHIER_JETON)
                && hash_equals(trim((string) file_get_contents(self::FICHIER_JETON)), $jetonRecu);
        }
        return $actif;
    }

    // Fonction qui donne le nom de la base à utiliser : la base de test pendant les tests
    public static function nomBase()
    {
        return self::actif() ? BDD_NOM . '_test' : BDD_NOM;
    }

    // Fonction qui donne le créneau imposé par les tests : 'midi', 'soir', 'ferme' ou null
    public static function creneauImpose()
    {
        if (!self::actif()) {
            return null;
        }
        $creneau = $_SERVER['HTTP_X_TEST_CRENEAU'] ?? '';
        return in_array($creneau, ['midi', 'soir', 'ferme'], true) ? $creneau : null;
    }
}
