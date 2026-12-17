<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../ModeTest.php';

// En ligne (MODE_DEVELOPPEMENT à false) : les erreurs PHP sont écrites dans le journal
// du serveur mais jamais affichées. Un message d'erreur montre des chemins de fichiers
// ou des requêtes SQL, utiles à un pirate.
ini_set('display_errors', MODE_DEVELOPPEMENT ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set(FUSEAU_HORAIRE);

class MaConnexion
{
    // étape 1 : la propriété qui garde la connexion PDO
    private $connexionPDO;

    // étape 2 : le constructeur ouvre la connexion avec les valeurs de config.php
    public function __construct()
    {
        try {
            // pendant les tests de régression : base de test (voir php/ModeTest.php)
            $dsn = "mysql:host=" . BDD_HOTE . ";dbname=" . ModeTest::nomBase() . ";charset=utf8mb4";
            $this->connexionPDO = new PDO($dsn, BDD_UTILISATEUR, BDD_MOT_DE_PASSE);
            $this->connexionPDO->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connexionPDO->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // vraies requêtes préparées côté MySQL (et nombres renvoyés en nombres)
            $this->connexionPDO->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

            // NOW() et CURRENT_TIMESTAMP à l'heure de La Réunion, même si le serveur est ailleurs
            $this->connexionPDO->exec("SET time_zone = '" . DECALAGE_HORAIRE_SQL . "'");

        } catch (PDOException $e) {
            // le message d'erreur peut contenir des infos sur le serveur :
            // on l'écrit dans le journal d'erreurs PHP et on l'affiche seulement en local
            error_log("Connexion BDD impossible : " . $e->getMessage());
            http_response_code(500);

            if (MODE_DEVELOPPEMENT) {
                exit("Erreur de connexion à la base : " . htmlspecialchars($e->getMessage()));
            }
            exit("Le service est momentanément indisponible. Merci de réessayer dans quelques minutes.");
        }
    }

    // Fonction qui donne la connexion aux classes Gestion... (une seule connexion par page)
    public function getPDO()
    {
        return $this->connexionPDO;
    }
}
