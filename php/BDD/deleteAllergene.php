<?php
// Script d'action du bouton « × » d'un allergène (gestionRepas.php)
// Refusé si l'allergène est encore utilisé par un repas.
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionAllergenes.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

$idAllergene = filter_var($_POST['idAllergene'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idAllergene === false) {
    Securite::messageAdmin('erreur', "Choisissez l'allergène à supprimer.");
    header("Location: ../../gestionRepas.php");
    exit;
}

$connexion = new MaConnexion();

if ((new GestionAllergenes($connexion))->deleteAllergene($idAllergene)) {
    Securite::messageAdmin('succes', "L'allergène a été supprimé.");
} else {
    Securite::messageAdmin('erreur', "Cet allergène est utilisé par un repas : retirez-le d'abord du repas.");
}

header("Location: ../../gestionRepas.php");
exit;
