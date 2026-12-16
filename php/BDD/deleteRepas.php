<?php
// Script d'action du bouton « Supprimer » d'un repas (gestionRepas.php)
// Les commandes déjà passées gardent le nom et le prix du repas (ID_Repas passe à NULL).
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionRepas.php';
require_once '../Securite.php';
require_once '../outils.php';

Securite::demarrerSession();
Securite::exigerAdmin();

$idRepas = filter_var($_POST['idRepas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idRepas === false) {
    http_response_code(400);
    exit("Demande invalide.");
}

$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);

$repas = $gestionRepas->selectRepas_ID($idRepas);
$image = $gestionRepas->deleteRepas($idRepas);

if ($image === false) {
    Securite::messageAdmin('erreur', "Le repas n'a pas pu être supprimé.");
} else {
    // photo plus utilisée par aucun repas : on efface aussi le fichier
    if ($image !== '' && $gestionRepas->compterRepas_Image($image) === 0) {
        supprimerFichierPhoto($image);
    }
    Securite::messageAdmin('succes', "« " . $repas['Nom_Repas'] . " » a été supprimé.");
}

header("Location: ../../gestionRepas.php");
exit;
