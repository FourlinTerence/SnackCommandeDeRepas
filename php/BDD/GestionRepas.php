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

    // Fonction qui passe un repas en disponible (true) ou indisponible (false)
    // Un repas indisponible reste affiché sur la carte, grisé et bloqué (CA-02, CA-12).
    public function maj_Disponibilite($idRepas, $disponible)
    {
        try {
            $requete = "UPDATE repas SET Disponible = ? WHERE ID_Repas = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $disponible ? 1 : 0, PDO::PARAM_INT);
            $requete_preparee->bindValue(2, $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();
            return true;

        } catch (PDOException $e) {
            error_log("maj_Disponibilite : " . $e->getMessage());
            return false;
        }
    }

    // Fonction qui affiche (true) ou retire (false) un repas de la carte du jour
    public function maj_AfficheCarte($idRepas, $afficheCarte)
    {
        try {
            $requete = "UPDATE repas SET Affiche_Carte = ? WHERE ID_Repas = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $afficheCarte ? 1 : 0, PDO::PARAM_INT);
            $requete_preparee->bindValue(2, $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();
            return true;

        } catch (PDOException $e) {
            error_log("maj_AfficheCarte : " . $e->getMessage());
            return false;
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

    // ------------------------------------------------------------
    // Gestion des fiches repas (mode administrateur)
    // ------------------------------------------------------------

    // Fonction qui sélectionne tous les repas (à la carte d'abord, puis par nom)
    // pour la page « Gérer les repas » : le gérant y retrouve aussi les repas masqués
    public function selectTousLesRepas()
    {
        try {
            $requete = "SELECT ID_Repas, Nom_Repas, Description, Prix, Image, Disponible, Affiche_Carte
                FROM repas
                ORDER BY Affiche_Carte DESC, Nom_Repas";

            $resultat = $this->connexionPDO->query($requete);
            return $resultat->fetchAll();

        } catch (PDOException $e) {
            error_log("selectTousLesRepas : " . $e->getMessage());
            return [];
        }
    }

    // Fonction qui sélectionne un repas par son ID (null s'il n'existe pas)
    public function selectRepas_ID($idRepas)
    {
        try {
            $requete = "SELECT ID_Repas, Nom_Repas, Description, Prix, Image, Disponible, Affiche_Carte
                FROM repas WHERE ID_Repas = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();
            $repas = $requete_preparee->fetch();
            return $repas ?: null;

        } catch (PDOException $e) {
            error_log("selectRepas_ID : " . $e->getMessage());
            return null;
        }
    }

    // Fonction qui crée un repas avec ses allergènes et ses options
    //   $allergenes : tableau d'ID d'allergènes, ex. [2, 12]
    //   $options    : tableau de textes, ex. ["Avec piment", "Sans piment"]
    // Le nouveau repas est disponible mais pas encore à la carte, sauf si $afficheCarte vaut true.
    // Retour : l'ID du repas créé, ou false en cas d'erreur
    public function insertionRepas($nom, $description, $prix, $image, $allergenes, $options, $afficheCarte = false)
    {
        try {
            $this->connexionPDO->beginTransaction();

            $requete = "INSERT INTO repas (Nom_Repas, Description, Prix, Image, Affiche_Carte)
                VALUES (:nom, :description, :prix, :image, :afficheCarte)";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(':nom', $nom);
            $requete_preparee->bindValue(':description', $description === '' ? null : $description, $description === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $requete_preparee->bindValue(':prix', $prix);
            $requete_preparee->bindValue(':image', $image, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $requete_preparee->bindValue(':afficheCarte', $afficheCarte ? 1 : 0, PDO::PARAM_INT);
            $requete_preparee->execute();

            $idRepas = (int) $this->connexionPDO->lastInsertId();
            $this->enregistrerAllergenesEtOptions($idRepas, $allergenes, $options);

            $this->connexionPDO->commit();
            return $idRepas;

        } catch (PDOException $e) {
            $this->annulerTransaction();
            error_log("insertionRepas : " . $e->getMessage());
            return false;
        }
    }

    // Fonction qui modifie un repas, ses allergènes et ses options
    //   $image : nouveau chemin de photo, ou null pour garder la photo actuelle
    // Les anciennes commandes ne changent pas : elles ont gardé leur nom, prix et option.
    public function maj_Repas($idRepas, $nom, $description, $prix, $image, $allergenes, $options)
    {
        try {
            $this->connexionPDO->beginTransaction();

            $requete = "UPDATE repas SET Nom_Repas = :nom, Description = :description, Prix = :prix"
                . ($image !== null ? ", Image = :image" : "")
                . " WHERE ID_Repas = :idRepas";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(':nom', $nom);
            $requete_preparee->bindValue(':description', $description === '' ? null : $description, $description === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $requete_preparee->bindValue(':prix', $prix);
            if ($image !== null) {
                $requete_preparee->bindValue(':image', $image);
            }
            $requete_preparee->bindValue(':idRepas', $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();

            // allergènes et options : on efface tout puis on réenregistre la nouvelle liste
            $this->enregistrerAllergenesEtOptions($idRepas, $allergenes, $options, true);

            $this->connexionPDO->commit();
            return true;

        } catch (PDOException $e) {
            $this->annulerTransaction();
            error_log("maj_Repas : " . $e->getMessage());
            return false;
        }
    }

    // Fonction qui supprime un repas (ses options et ses allergènes partent en cascade ;
    // les lignes des anciennes commandes gardent le nom et le prix, avec ID_Repas à NULL)
    // Retour : le chemin de la photo du repas supprimé (pour effacer le fichier), ou false
    public function deleteRepas($idRepas)
    {
        try {
            $repas = $this->selectRepas_ID($idRepas);
            if (!$repas) {
                return false;
            }

            $requete = "DELETE FROM repas WHERE ID_Repas = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idRepas, PDO::PARAM_INT);
            $requete_preparee->execute();
            return $repas['Image'] ?? '';

        } catch (PDOException $e) {
            error_log("deleteRepas : " . $e->getMessage());
            return false;
        }
    }

    // Fonction qui compte les repas qui utilisent une photo (avant d'effacer le fichier)
    public function compterRepas_Image($image)
    {
        try {
            $requete = "SELECT COUNT(*) FROM repas WHERE Image = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $image);
            $requete_preparee->execute();
            return (int) $requete_preparee->fetchColumn();

        } catch (PDOException $e) {
            error_log("compterRepas_Image : " . $e->getMessage());
            return 1; // en cas de doute, on garde le fichier
        }
    }

    // enregistre les liens repas ↔ allergènes et les options d'un repas
    // (appelée dans la transaction de insertionRepas et maj_Repas)
    private function enregistrerAllergenesEtOptions($idRepas, $allergenes, $options, $effacerAvant = false)
    {
        if ($effacerAvant) {
            $requete_preparee = $this->connexionPDO->prepare("DELETE FROM repas_allergene WHERE ID_Repas = ?");
            $requete_preparee->execute([$idRepas]);
            $requete_preparee = $this->connexionPDO->prepare("DELETE FROM option_repas WHERE ID_Repas = ?");
            $requete_preparee->execute([$idRepas]);
        }

        $requete_preparee = $this->connexionPDO->prepare("INSERT INTO repas_allergene (ID_Repas, ID_Allergene) VALUES (?, ?)");
        foreach ($allergenes as $idAllergene) {
            $requete_preparee->execute([$idRepas, $idAllergene]);
        }

        $requete_preparee = $this->connexionPDO->prepare("INSERT INTO option_repas (ID_Repas, Nom_Option) VALUES (?, ?)");
        foreach ($options as $uneOption) {
            $requete_preparee->execute([$idRepas, $uneOption]);
        }
    }

    // annule la transaction en cours, s'il y en a une
    private function annulerTransaction()
    {
        if ($this->connexionPDO->inTransaction()) {
            $this->connexionPDO->rollBack();
        }
    }
}
