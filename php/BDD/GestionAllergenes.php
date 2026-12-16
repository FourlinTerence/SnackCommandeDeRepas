<?php
require_once __DIR__ . '/connexionbdd.php';

class GestionAllergenes
{
    private $connexionPDO;

    // la classe utilise la connexion déjà ouverte par la page
    public function __construct(MaConnexion $connexion)
    {
        $this->connexionPDO = $connexion->getPDO();
    }

    // Fonction qui sélectionne tous les allergènes, avec le nombre de repas qui les utilisent
    public function selectAllergenes()
    {
        try {
            $requete = "SELECT allergene.ID_Allergene, allergene.Nom_Allergene, COUNT(repas_allergene.ID_Repas) AS Nombre_Repas
                FROM allergene
                LEFT JOIN repas_allergene ON repas_allergene.ID_Allergene = allergene.ID_Allergene
                GROUP BY allergene.ID_Allergene, allergene.Nom_Allergene
                ORDER BY allergene.Nom_Allergene";

            $resultat = $this->connexionPDO->query($requete);
            return $resultat->fetchAll();

        } catch (PDOException $e) {
            error_log("selectAllergenes : " . $e->getMessage());
            return [];
        }
    }

    // Fonction qui ajoute un allergène
    // Retour : true si ajouté, sinon un message pour le gérant
    public function insertionAllergene($nom)
    {
        try {
            $requete = "INSERT INTO allergene (Nom_Allergene) VALUES (?)";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $nom);
            $requete_preparee->execute();
            return true;

        } catch (PDOException $e) {
            // 23000 : le nom existe déjà (colonne UNIQUE)
            if ($e->getCode() === '23000') {
                return "L'allergène « " . $nom . " » existe déjà.";
            }
            error_log("insertionAllergene : " . $e->getMessage());
            return "L'allergène n'a pas pu être ajouté.";
        }
    }

    // Fonction qui dit si un allergène est utilisé par au moins un repas
    public function allergeneUtilise($idAllergene)
    {
        try {
            $requete = "SELECT COUNT(*) FROM repas_allergene WHERE ID_Allergene = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idAllergene, PDO::PARAM_INT);
            $requete_preparee->execute();
            return (int) $requete_preparee->fetchColumn() > 0;

        } catch (PDOException $e) {
            error_log("allergeneUtilise : " . $e->getMessage());
            return true; // en cas de doute, on ne supprime pas
        }
    }

    // Fonction qui supprime un allergène s'il n'est utilisé par aucun repas
    // (la base refuse aussi : clé étrangère en RESTRICT)
    public function deleteAllergene($idAllergene)
    {
        try {
            if ($this->allergeneUtilise($idAllergene)) {
                return false;
            }

            $requete = "DELETE FROM allergene WHERE ID_Allergene = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idAllergene, PDO::PARAM_INT);
            $requete_preparee->execute();
            return true;

        } catch (PDOException $e) {
            error_log("deleteAllergene : " . $e->getMessage());
            return false;
        }
    }
}
