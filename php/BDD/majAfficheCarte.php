<?php
// Script d'action des boutons qui mettent un repas à la carte du jour ou l'en retirent :
//   - « Retirer » sur la carte (mode administrateur) ;
//   - « + » / « − » dans le tableau de « Gestion des repas » (retour=gestion).
// Un repas retiré reste en base : il apparaît « Retiré » dans le tableau, avec un bouton +.
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionRepas.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

// étape 1 : contrôle des valeurs envoyées
$idRepas = filter_var($_POST['idRepas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$afficheCarte = $_POST['afficheCarte'] ?? '';

if ($idRepas === false || !in_array($afficheCarte, ['0', '1'], true)) {
    http_response_code(400);
    exit("Demande invalide.");
}

// étape 2 : mise à jour
$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);
$gestionRepas->maj_AfficheCarte($idRepas, $afficheCarte === '1');

// message de confirmation (affiché en haut de la page suivante)
$repas = $gestionRepas->selectRepas_ID($idRepas);
if ($repas) {
    Securite::messageAdmin('succes', $afficheCarte === '1'
        ? "« " . $repas['Nom_Repas'] . " » est à la carte du jour."
        : "« " . $repas['Nom_Repas'] . " » est retiré de la carte. Vous le retrouvez dans « Gérer les repas ».");
}

// retour sur la page d'où vient le clic : la carte, ou « Gérer les repas » (retour=gestion)
if (($_POST['retour'] ?? '') === 'gestion') {
    header("Location: ../../gestionRepas.php");
} else {
    header("Location: ../../index.php");
}
exit;
