<?php
// Script d'action des boutons « Supprimer » (une commande) et « Tout supprimer » (commandesDuJour.php)
//   idCommande=5 : supprime la commande n° 5
//   toutes=1     : supprime toutes les commandes
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionCommandes.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

$connexion = new MaConnexion();
$gestionCommandes = new GestionCommandes($connexion);

if (($_POST['toutes'] ?? '') === '1') {
    $nombre = $gestionCommandes->deleteToutesLesCommandes();
    Securite::messageAdmin('succes', $nombre . " commande" . ($nombre > 1 ? "s supprimées." : " supprimée."));
} else {
    $idCommande = filter_var($_POST['idCommande'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idCommande === false) {
        http_response_code(400);
        exit("Demande invalide.");
    }
    $gestionCommandes->deleteCommande($idCommande);
    Securite::messageAdmin('succes', "Commande n° " . $idCommande . " supprimée.");
}

header("Location: ../../commandesDuJour.php");
exit;
