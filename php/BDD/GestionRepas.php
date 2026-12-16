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
}
