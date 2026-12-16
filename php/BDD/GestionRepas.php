<?php
require_once __DIR__ . '/connexionbdd.php';

class GestionRepas
{
    private $connexionPDO;

    // la classe utilise la connexion déjà ouverte par la page
    public function __construct(MaConnexion $connexion)
    {
        $this->connexionPDO = $connexion->getPDO();
    }

    // Fonction qui sélectionne les repas de la carte du jour (affichés côté client)
    // Les repas disponibles passent en premier, les indisponibles restent visibles à la fin.
    public function selectRepasCarte()
    {
        try {
            $requete = "SELECT ID_Repas, Nom_Repas, Description, Prix, Image, Disponible
                FROM repas
                WHERE Affiche_Carte = 1
                ORDER BY Disponible DESC, Nom_Repas";

            $resultat = $this->connexionPDO->query($requete);
            return $resultat->fetchAll();

        } catch (PDOException $e) {
            // la page affiche alors « pas de repas » au lieu d'une erreur
            error_log("selectRepasCarte : " . $e->getMessage());
            return [];
        }
    }

    // Fonction qui sélectionne les options d'un repas (ex. « Sans piment »)
    public function selectOptions_Repas($idRepas)
    {
        try {
            $requete = "SELECT ID_Option, Nom_Option FROM option_repas WHERE ID_Repas = ? ORDER BY ID_Option";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();
            return $requete_preparee->fetchAll();

        } catch (PDOException $e) {
            error_log("selectOptions_Repas : " . $e->getMessage());
            return [];
        }
    }

    // Fonction qui sélectionne les allergènes d'un repas, par ordre alphabétique
    public function selectAllergenes_Repas($idRepas)
    {
        try {
            $requete = "SELECT allergene.ID_Allergene, allergene.Nom_Allergene
                FROM repas_allergene
                INNER JOIN allergene ON allergene.ID_Allergene = repas_allergene.ID_Allergene
                WHERE repas_allergene.ID_Repas = ?
                ORDER BY allergene.Nom_Allergene";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();
            return $requete_preparee->fetchAll();

        } catch (PDOException $e) {
            error_log("selectAllergenes_Repas : " . $e->getMessage());
            return [];
        }
    }
}
