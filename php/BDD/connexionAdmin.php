<?php
// Script d'action de la fenêtre « Espace gérant » (index.php)
// Bon mot de passe : la session passe en mode administrateur, retour à la carte.
// Mauvais mot de passe : la tentative est comptée, retour à la carte avec la fenêtre ouverte.
require_once 'GestionAdministrateur.php';
require_once '../Securite.php';

Securite::demarrerSession();

// Fonction qui renvoie à la carte avec la fenêtre de connexion ouverte et un message
function retourConnexion($message)
{
    $_SESSION['erreurConnexion'] = $message;
    header("Location: ../../index.php?connexion=1");
    exit;
}

// seul l'envoi du formulaire est accepté
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../index.php");
    exit;
}

// étape 1 : jeton anti-CSRF
if (!Securite::verifierJeton($_POST['jeton'] ?? '')) {
    retourConnexion("La page a expiré. Merci de réessayer.");
}

$connexion = new MaConnexion();
$gestionAdministrateur = new GestionAdministrateur($connexion);
$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

// étape 2 : trop d'essais ratés récemment depuis cette adresse ? on ne vérifie même pas
$essais = $gestionAdministrateur->compterTentatives($ip, GestionAdministrateur::DUREE_BLOCAGE_MINUTES);
if ($essais >= GestionAdministrateur::ESSAIS_MAX) {
    retourConnexion("Trop d'essais. Réessayez dans " . GestionAdministrateur::DUREE_BLOCAGE_MINUTES . " minutes.");
}

// étape 3 : vérification du mot de passe (haché en base avec password_hash)
$motDePasse = (string) ($_POST['motDePasse'] ?? '');
$idAdmin = $gestionAdministrateur->verifierConnexion(GestionAdministrateur::IDENTIFIANT_GERANT, $motDePasse);

if ($idAdmin === false) {
    $gestionAdministrateur->insertionTentative($ip);
    $restants = GestionAdministrateur::ESSAIS_MAX - $essais - 1;

    if ($restants <= 0) {
        retourConnexion("Mot de passe incorrect. Trop d'essais : réessayez dans " . GestionAdministrateur::DUREE_BLOCAGE_MINUTES . " minutes.");
    }
    retourConnexion("Mot de passe incorrect.");
}

// étape 4 : connexion réussie
$gestionAdministrateur->deleteTentatives($ip);
Securite::connecterAdmin($idAdmin);

header("Location: ../../index.php");
exit;
