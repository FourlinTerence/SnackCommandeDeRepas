<?php
// Script d'action du formulaire « Nouvel allergène » (gestionRepas.php)
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionAllergenes.php';
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

$nom = trim((string) ($_POST['nomAllergene'] ?? ''));

if ($nom === '' || mb_strlen($nom) > 50) {
    Securite::messageAdmin('erreur', "Indiquez un nom d'allergène (50 caractères au maximum).");
} else {
    // première lettre en majuscule, comme les autres allergènes de la liste
    $nom = mb_strtoupper(mb_substr($nom, 0, 1)) . mb_substr($nom, 1);

    $connexion = new MaConnexion();
    $resultat = (new GestionAllergenes($connexion))->insertionAllergene($nom);

    if ($resultat === true) {
        Securite::messageAdmin('succes', "L'allergène « " . $nom . " » a été ajouté.");
    } else {
        Securite::messageAdmin('erreur', $resultat);
    }
}

header("Location: ../../gestionRepas.php#titreAllergenes");
exit;
