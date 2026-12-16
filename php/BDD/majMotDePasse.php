<?php
// Script d'action du formulaire « Mot de passe du gérant » (gestionRepas.php)
// Le gérant donne son mot de passe actuel, puis deux fois le nouveau.
require_once 'GestionAdministrateur.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

// Fonction qui renvoie au formulaire avec un message
function retourMotDePasse($type, $message)
{
    Securite::messageAdmin($type, $message);
    header("Location: ../../gestionRepas.php");
    exit;
}

$actuel = (string) ($_POST['motDePasseActuel'] ?? '');
$nouveau = (string) ($_POST['nouveauMotDePasse'] ?? '');
$confirmation = (string) ($_POST['confirmationMotDePasse'] ?? '');

$connexion = new MaConnexion();
$gestionAdministrateur = new GestionAdministrateur($connexion);
$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

// étape 1 : même limite que la connexion (5 essais faux en 15 minutes),
// pour qu'une session laissée ouverte ne permette pas de deviner le mot de passe
if ($gestionAdministrateur->compterTentatives($ip, GestionAdministrateur::DUREE_BLOCAGE_MINUTES) >= GestionAdministrateur::ESSAIS_MAX) {
    retourMotDePasse('erreur', "Trop d'essais. Réessayez dans " . GestionAdministrateur::DUREE_BLOCAGE_MINUTES . " minutes.");
}

// étape 2 : le mot de passe actuel doit être le bon
if ($gestionAdministrateur->verifierConnexion(GestionAdministrateur::IDENTIFIANT_GERANT, $actuel) !== (int) $_SESSION['ID_Admin']) {
    $gestionAdministrateur->insertionTentative($ip);
    retourMotDePasse('erreur', "Le mot de passe actuel est incorrect.");
}

// étape 3 : le nouveau mot de passe
$longueur = mb_strlen($nouveau);

if ($longueur < GestionAdministrateur::LONGUEUR_MIN_MOT_DE_PASSE) {
    retourMotDePasse('erreur', "Le nouveau mot de passe doit contenir au moins " . GestionAdministrateur::LONGUEUR_MIN_MOT_DE_PASSE . " caractères.");
}
if (strlen($nouveau) > GestionAdministrateur::LONGUEUR_MAX_MOT_DE_PASSE) {
    retourMotDePasse('erreur', "Le nouveau mot de passe est trop long (" . GestionAdministrateur::LONGUEUR_MAX_MOT_DE_PASSE . " caractères au maximum).");
}
if (!hash_equals($nouveau, $confirmation)) {
    retourMotDePasse('erreur', "Les deux nouveaux mots de passe ne sont pas identiques.");
}
if ($nouveau === $actuel) {
    retourMotDePasse('erreur', "Le nouveau mot de passe doit être différent de l'actuel.");
}

// étape 4 : enregistrement (haché avec password_hash dans la classe)
if (!$gestionAdministrateur->maj_MotDePasse((int) $_SESSION['ID_Admin'], $nouveau)) {
    retourMotDePasse('erreur', "Le mot de passe n'a pas pu être changé. Merci de réessayer.");
}

// nouvel identifiant de session et nouveau jeton, par précaution
Securite::connecterAdmin((int) $_SESSION['ID_Admin']);
retourMotDePasse('succes', "Votre mot de passe a été changé. Utilisez-le à la prochaine connexion.");
