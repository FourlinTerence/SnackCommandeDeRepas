<?php
// Script d'action du formulaire de commande (panier.php)
// Contrôle tout ce qui arrive du navigateur, enregistre la commande puis redirige :
//   - vers confirmation.php si tout va bien
//   - vers panier.php avec les messages d'erreur sinon
require_once 'GestionCommandes.php';
require_once '../Securite.php';
require_once '../Creneau.php';

Securite::demarrerSession();

// Fonction qui renvoie au panier avec les erreurs et les valeurs déjà saisies
function retourPanier($erreurs, $valeurs)
{
    $_SESSION['formulaireCommande'] = ['erreurs' => $erreurs, 'valeurs' => $valeurs];
    header("Location: ../../panier.php#formulaireCommande");
    exit;
}

// seul l'envoi du formulaire est accepté
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../panier.php");
    exit;
}

// étape 1 : récupération des champs (trim enlève les espaces au début et à la fin)
$nom = trim((string) ($_POST['nom'] ?? ''));
$prenom = trim((string) ($_POST['prenom'] ?? ''));
$telephone = trim((string) ($_POST['telephone'] ?? ''));
$valeurs = ['nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone];
$erreurs = [];

// étape 2 : jeton anti-CSRF (le formulaire vient bien de notre site)
if (!Securite::verifierJeton($_POST['jeton'] ?? '')) {
    retourPanier(['general' => "La page a expiré. Merci de valider à nouveau votre commande."], $valeurs);
}

// étape 2 bis : champ piège « siteWeb ». Il est invisible pour les clients (panier.php) :
// seuls les robots qui remplissent tous les champs le complètent.
if (trim((string) ($_POST['siteWeb'] ?? '')) !== '') {
    retourPanier(['general' => "Votre commande n'a pas pu être envoyée. Merci de réessayer."], $valeurs);
}

// étape 3 : créneau ouvert (CA-08)
$creneau = Creneau::creneauActuel();
if ($creneau === null) {
    retourPanier(['general' => "Les commandes en ligne sont fermées pour le moment. Horaires : " . strip_tags(Creneau::texteHoraires()) . "."], $valeurs);
}

// étape 4 : nom et prénom (CA-07) : lettres, espaces, apostrophes et tirets, 50 caractères max
$formatNom = "/^\p{L}[\p{L}\s'’-]*$/u";

if ($nom === '') {
    $erreurs['nom'] = "Indiquez votre nom.";
} elseif (mb_strlen($nom) > 50 || !preg_match($formatNom, $nom)) {
    $erreurs['nom'] = "Le nom ne doit contenir que des lettres (50 au maximum).";
}

if ($prenom === '') {
    $erreurs['prenom'] = "Indiquez votre prénom.";
} elseif (mb_strlen($prenom) > 50 || !preg_match($formatNom, $prenom)) {
    $erreurs['prenom'] = "Le prénom ne doit contenir que des lettres (50 au maximum).";
}

// étape 5 : téléphone : 10 chiffres commençant par 0, ou +262 / +33 suivi de 9 chiffres
// On enlève d'abord les espaces, points et tirets (« 0692 12 34 56 » est accepté).
$telephoneNettoye = preg_replace('/[\s.\-]/', '', $telephone);

if ($telephone === '') {
    $erreurs['telephone'] = "Indiquez votre numéro de téléphone.";
} elseif (!preg_match('/^(0|\+262|\+33)[1-9][0-9]{8}$/', $telephoneNettoye)) {
    $erreurs['telephone'] = "Numéro invalide. Exemple : 0692 12 34 56.";
}

// étape 6 : le panier, envoyé en JSON par script/JS/pagePanier.js
$panier = json_decode((string) ($_POST['panier'] ?? ''), true);
$lignes = [];

if (!is_array($panier) || count($panier) === 0) {
    $erreurs['general'] = "Votre panier est vide.";
} elseif (count($panier) > 30) {
    $erreurs['general'] = "Votre panier contient trop de lignes.";
} else {
    foreach ($panier as $uneLigne) {
        if (!is_array($uneLigne)) {
            $erreurs['general'] = "Votre panier contient une erreur. Videz-le puis ajoutez à nouveau vos plats.";
            break;
        }
        $idRepas = filter_var($uneLigne['idRepas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantite = filter_var($uneLigne['quantite'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
        $option = $uneLigne['option'] ?? '';

        if ($idRepas === false || $quantite === false || !is_string($option)) {
            $erreurs['general'] = "Votre panier contient une erreur. Videz-le puis ajoutez à nouveau vos plats.";
            break;
        }
        // seuls ces 3 champs sont gardés : le nom et le prix envoyés par le navigateur sont ignorés
        $lignes[] = ['idRepas' => $idRepas, 'option' => $option, 'quantite' => $quantite];
    }
}

if (!empty($erreurs)) {
    retourPanier($erreurs, $valeurs);
}

// étape 7 : enregistrement (prix relus dans la base, transaction)
$connexion = new MaConnexion();
$gestionCommandes = new GestionCommandes($connexion);
$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

// limite anti-abus : trop de commandes envoyées récemment depuis cette adresse
if ($gestionCommandes->compterEnvois($ip, GestionCommandes::DUREE_LIMITE_MINUTES) >= GestionCommandes::ENVOIS_MAX) {
    retourPanier(['general' => "Trop de commandes envoyées en peu de temps. Merci de réessayer dans quelques minutes ou d'appeler le snack."], $valeurs);
}

$resultat = $gestionCommandes->insertionCommande($nom, $prenom, $telephoneNettoye, $creneau, $lignes);

// un texte = la commande a été refusée (plat épuisé, erreur technique...)
if (!is_int($resultat)) {
    retourPanier(['general' => $resultat], $valeurs);
}

$gestionCommandes->insertionEnvoi($ip);

// étape 8 : ménage RGPD, les commandes de plus de 30 jours sont supprimées
$gestionCommandes->deleteCommandesAnciennes(30);

// étape 9 : l'écran de confirmation n'affiche que la commande gardée en session
// (on ne met pas l'ID dans l'adresse : personne ne peut voir la commande d'un autre)
unset($_SESSION['formulaireCommande']);
$_SESSION['derniereCommande'] = $resultat;

header("Location: ../../confirmation.php");
exit;
