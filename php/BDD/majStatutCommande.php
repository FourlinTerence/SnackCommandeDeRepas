<?php
// Script d'action des boutons « Retirée » / « Non retirée » / « À préparer » (commandesDuJour.php)
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionCommandes.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

$idCommande = filter_var($_POST['idCommande'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$statut = $_POST['statut'] ?? '';

if ($idCommande === false || !in_array($statut, ['a_preparer', 'retiree', 'non_retiree'], true)) {
    http_response_code(400);
    exit("Demande invalide.");
}

$connexion = new MaConnexion();
(new GestionCommandes($connexion))->maj_Statut($idCommande, $statut);

// retour sur la carte de la commande modifiée
header("Location: ../../commandesDuJour.php#commande-" . $idCommande);
exit;
