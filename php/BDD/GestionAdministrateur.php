<?php
require_once __DIR__ . '/connexionbdd.php';

class GestionAdministrateur
{
    // La fenêtre de connexion validée par le gérant ne demande que le mot de passe :
    // on vérifie donc toujours le compte « gerant » de la table administrateur.
    const IDENTIFIANT_GERANT = 'gerant';

    // Limite anti-devinette : 5 mots de passe faux en 15 minutes par adresse IP
    const ESSAIS_MAX = 5;
    const DUREE_BLOCAGE_MINUTES = 15;

    // Mot de passe du gérant : 10 caractères minimum, 72 maximum (limite de password_hash)
    const LONGUEUR_MIN_MOT_DE_PASSE = 10;
    const LONGUEUR_MAX_MOT_DE_PASSE = 72;

    private $connexionPDO;

    // la classe utilise la connexion déjà ouverte par la page
    public function __construct(MaConnexion $connexion)
    {
        $this->connexionPDO = $connexion->getPDO();
    }

    // Fonction qui vérifie le mot de passe d'un administrateur
    // Retour : l'ID de l'administrateur si le mot de passe est bon, sinon false
    public function verifierConnexion($identifiant, $motDePasse)
    {
        try {
            $requete = "SELECT ID_Administrateur, Mot_De_Passe FROM administrateur WHERE Identifiant = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $identifiant);
            $requete_preparee->execute();
            $admin = $requete_preparee->fetch();

            // Si le compte n'existe pas, on vérifie quand même contre un faux hachage :
            // la réponse prend le même temps, on ne peut pas deviner si le compte existe.
            $hachage = $admin ? $admin['Mot_De_Passe'] : '$2y$12$G7JyQuweXDsx4BUmvs9HqO98IQKFiLbcZPNM3Hh0NWh4Ew8C4P.WK';

            if (password_verify($motDePasse, $hachage) && $admin) {
                return (int) $admin['ID_Administrateur'];
            }
            return false;

        } catch (PDOException $e) {
            error_log("verifierConnexion : " . $e->getMessage());
            return false;
        }
    }

    // Fonction qui remplace le mot de passe d'un administrateur
    // Le mot de passe est haché avec password_hash : la base ne contient jamais le mot de passe lui-même.
    // Retour : true si le mot de passe a été changé, sinon false
    public function maj_MotDePasse($idAdmin, $motDePasse)
    {
        try {
            $requete = "UPDATE administrateur SET Mot_De_Passe = ? WHERE ID_Administrateur = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, password_hash($motDePasse, PASSWORD_DEFAULT));
            $requete_preparee->bindValue(2, $idAdmin, PDO::PARAM_INT);
            $requete_preparee->execute();
            return $requete_preparee->rowCount() === 1;

        } catch (PDOException $e) {
            error_log("maj_MotDePasse : " . $e->getMessage());
            return false;
        }
    }

    // Fonction qui enregistre un mot de passe faux pour une adresse IP
    public function insertionTentative($ip)
    {
        try {
            // ménage : les tentatives de plus d'un jour ne servent plus
            $this->connexionPDO->exec("DELETE FROM tentative_connexion WHERE Date_Tentative < NOW() - INTERVAL 1 DAY");

            $requete = "INSERT INTO tentative_connexion (Adresse_IP) VALUES (?)";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $ip);
            $requete_preparee->execute();

        } catch (PDOException $e) {
            error_log("insertionTentative : " . $e->getMessage());
        }
    }

    // Fonction qui compte les mots de passe faux d'une adresse IP depuis $minutes minutes
    public function compterTentatives($ip, $minutes)
    {
        try {
            $requete = "SELECT COUNT(*) FROM tentative_connexion
                WHERE Adresse_IP = ? AND Date_Tentative > NOW() - INTERVAL ? MINUTE";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $ip);
            $requete_preparee->bindValue(2, $minutes, PDO::PARAM_INT);
            $requete_preparee->execute();
            return (int) $requete_preparee->fetchColumn();

        } catch (PDOException $e) {
            // en cas de doute, on considère l'adresse comme bloquée
            error_log("compterTentatives : " . $e->getMessage());
            return self::ESSAIS_MAX;
        }
    }

    // Fonction qui efface les tentatives d'une adresse IP (après une connexion réussie)
    public function deleteTentatives($ip)
    {
        try {
            $requete = "DELETE FROM tentative_connexion WHERE Adresse_IP = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $ip);
            $requete_preparee->execute();

        } catch (PDOException $e) {
            error_log("deleteTentatives : " . $e->getMessage());
        }
    }
}
