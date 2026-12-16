<?php
// Script d'action des boutons « Mettre indisponible » / « Remettre disponible » (CA-12)
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionRepas.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

// étape 1 : contrôle des valeurs envoyées
$idRepas = filter_var($_POST['idRepas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$disponible = $_POST['disponible'] ?? '';

if ($idRepas === false || !in_array($disponible, ['0', '1'], true)) {
    http_response_code(400);
    exit("Demande invalide.");
}

// étape 2 : mise à jour
$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);
$gestionRepas->maj_Disponibilite($idRepas, $disponible === '1');

// retour sur la page d'où vient le clic : la carte, ou « Gérer les repas » (retour=gestion)
if (($_POST['retour'] ?? '') === 'gestion') {
    header("Location: ../../gestionRepas.php");
} else {
    header("Location: ../../index.php#repas-" . $idRepas);
}
exit;
