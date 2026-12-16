<?php
require_once __DIR__ . '/connexionbdd.php';

class GestionCommandes
{
    private $connexionPDO;

    // la classe utilise la connexion déjà ouverte par la page
    public function __construct(MaConnexion $connexion)
    {
        $this->connexionPDO = $connexion->getPDO();
    }

    // Fonction qui enregistre une commande et ses lignes
    //   $lignes : tableau de lignes déjà contrôlées par le script d'action,
    //             ex. [ ['idRepas' => 1, 'option' => 'Sans piment', 'quantite' => 2], ... ]
    // Les noms et les prix sont relus dans la base : on ne fait jamais confiance
    // aux prix envoyés par le navigateur.
    // Tout est fait dans une transaction : soit toute la commande est enregistrée,
    // soit rien (ex. un plat devenu indisponible annule toute la commande).
    // Retour : l'ID de la commande (int) si tout va bien,
    //          sinon un message (string) à afficher au client.
    public function insertionCommande($nom, $prenom, $telephone, $creneau, $lignes)
    {
        try {
            $this->connexionPDO->beginTransaction();

            // étape 1 : on relit chaque repas et on calcule le total côté serveur
            $requete = "SELECT ID_Repas, Nom_Repas, Prix, Disponible, Affiche_Carte FROM repas WHERE ID_Repas = ?";
            $requete_repas = $this->connexionPDO->prepare($requete);

            $requete = "SELECT Nom_Option FROM option_repas WHERE ID_Repas = ?";
            $requete_options = $this->connexionPDO->prepare($requete);

            $lignesCompletes = [];
            $total = 0;

            foreach ($lignes as $uneLigne) {
                $requete_repas->bindValue(1, $uneLigne['idRepas'], PDO::PARAM_INT);
                $requete_repas->execute();
                $repas = $requete_repas->fetch();

                // repas supprimé ou retiré de la carte entre-temps
                if (!$repas || (int) $repas['Affiche_Carte'] !== 1) {
                    throw new RuntimeException("Un plat de votre panier n'est plus à la carte. Retirez-le puis validez à nouveau.");
                }
                // CA-10 : plat passé en indisponible juste avant la validation
                if ((int) $repas['Disponible'] !== 1) {
                    throw new RuntimeException("Désolé, « " . $repas['Nom_Repas'] . " » vient d'être épuisé. Retirez-le de votre panier ou choisissez un autre plat.");
                }

                // l'option doit être une des options du repas (ou vide si le repas n'en a pas)
                $requete_options->bindValue(1, $uneLigne['idRepas'], PDO::PARAM_INT);
                $requete_options->execute();
                $optionsPossibles = $requete_options->fetchAll(PDO::FETCH_COLUMN);

                if (empty($optionsPossibles)) {
                    $option = null;
                } elseif (in_array($uneLigne['option'], $optionsPossibles, true)) {
                    $option = $uneLigne['option'];
                } else {
                    throw new RuntimeException("L'option choisie pour « " . $repas['Nom_Repas'] . " » n'existe plus. Retirez ce plat puis ajoutez-le à nouveau.");
                }

                $lignesCompletes[] = [
                    'idRepas' => (int) $repas['ID_Repas'],
                    'nom' => $repas['Nom_Repas'],
                    'prix' => $repas['Prix'],
                    'quantite' => $uneLigne['quantite'],
                    'option' => $option,
                ];
                $total += $repas['Prix'] * $uneLigne['quantite'];
            }

            // étape 2 : la commande
            $requete = "INSERT INTO commande (Nom_Client, Prenom_Client, Telephone, Creneau, Total)
                VALUES (:nom, :prenom, :telephone, :creneau, :total)";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(':nom', $nom);
            $requete_preparee->bindValue(':prenom', $prenom);
            $requete_preparee->bindValue(':telephone', $telephone);
            $requete_preparee->bindValue(':creneau', $creneau);
            $requete_preparee->bindValue(':total', number_format($total, 2, '.', ''));
            $requete_preparee->execute();

            $idCommande = (int) $this->connexionPDO->lastInsertId();

            // étape 3 : les lignes (nom et prix copiés : la commande reste juste
            // même si le gérant modifie ou supprime le repas plus tard)
            $requete = "INSERT INTO ligne_commande (ID_Commande, ID_Repas, Nom_Repas, Prix_Unitaire, Quantite, Option_Choisie)
                VALUES (:idCommande, :idRepas, :nom, :prix, :quantite, :option)";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            foreach ($lignesCompletes as $uneLigne) {
                $requete_preparee->bindValue(':idCommande', $idCommande, PDO::PARAM_INT);
                $requete_preparee->bindValue(':idRepas', $uneLigne['idRepas'], PDO::PARAM_INT);
                $requete_preparee->bindValue(':nom', $uneLigne['nom']);
                $requete_preparee->bindValue(':prix', $uneLigne['prix']);
                $requete_preparee->bindValue(':quantite', $uneLigne['quantite'], PDO::PARAM_INT);
                $requete_preparee->bindValue(':option', $uneLigne['option'], $uneLigne['option'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $requete_preparee->execute();
            }

            $this->connexionPDO->commit();
            return $idCommande;

        } catch (PDOException $e) {
            // problème technique : détail dans le journal, message neutre au client
            // (ce catch doit rester AVANT RuntimeException : PDOException en est un cas particulier)
            $this->annulerTransaction();
            error_log("insertionCommande : " . $e->getMessage());
            return "Votre commande n'a pas pu être enregistrée. Merci de réessayer dans un instant.";

        } catch (RuntimeException $e) {
            // problème dans le panier (plat épuisé...) : message prévu pour le client
            $this->annulerTransaction();
            return $e->getMessage();
        }
    }

    // Fonction qui sélectionne une commande par son ID (pour l'écran de confirmation)
    public function selectCommande_ID($idCommande)
    {
        try {
            $requete = "SELECT ID_Commande, Nom_Client, Prenom_Client, Telephone, Creneau, Total, Date_Commande
                FROM commande WHERE ID_Commande = ?";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idCommande, PDO::PARAM_INT);
            $requete_preparee->execute();
            $commande = $requete_preparee->fetch();
            return $commande ?: null;

        } catch (PDOException $e) {
            error_log("selectCommande_ID : " . $e->getMessage());
            return null;
        }
    }

    // Fonction qui sélectionne les lignes (plats) d'une commande
    public function selectLignes_Commande($idCommande)
    {
        try {
            $requete = "SELECT Nom_Repas, Prix_Unitaire, Quantite, Option_Choisie
                FROM ligne_commande WHERE ID_Commande = ? ORDER BY ID_Ligne";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $idCommande, PDO::PARAM_INT);
            $requete_preparee->execute();
            return $requete_preparee->fetchAll();

        } catch (PDOException $e) {
            error_log("selectLignes_Commande : " . $e->getMessage());
            return [];
        }
    }

    // Fonction qui supprime les commandes de plus de $jours jours (données clients, RGPD)
    // Retour : le nombre de commandes supprimées (les lignes partent en cascade)
    public function deleteCommandesAnciennes($jours)
    {
        try {
            $requete = "DELETE FROM commande WHERE Date_Commande < NOW() - INTERVAL ? DAY";

            $requete_preparee = $this->connexionPDO->prepare($requete);
            $requete_preparee->bindValue(1, $jours, PDO::PARAM_INT);
            $requete_preparee->execute();
            return $requete_preparee->rowCount();

        } catch (PDOException $e) {
            error_log("deleteCommandesAnciennes : " . $e->getMessage());
            return 0;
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
