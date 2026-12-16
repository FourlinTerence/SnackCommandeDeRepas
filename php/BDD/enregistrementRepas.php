<?php
// Script d'action du formulaire « Ajouter un plat » / « Modifier un plat » (formulaireRepas.php)
// Un seul script pour les deux cas, car les contrôles sont identiques :
//   - sans idRepas : insertionRepas()
//   - avec idRepas : maj_Repas()
// Réservé au gérant : session administrateur + jeton CSRF obligatoires, sinon 403.
require_once 'GestionRepas.php';
require_once 'GestionAllergenes.php';
require_once '../Securite.php';
require_once '../outils.php';

Securite::demarrerSession();
Securite::exigerAdmin();

$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);
$gestionAllergenes = new GestionAllergenes($connexion);

// étape 1 : ajout ou modification ?
$idRepas = filter_var($_POST['idRepas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$repasActuel = null;

if ($idRepas) {
    $repasActuel = $gestionRepas->selectRepas_ID($idRepas);
    if (!$repasActuel) {
        Securite::messageAdmin('erreur', "Ce repas n'existe plus.");
        header("Location: ../../gestionRepas.php");
        exit;
    }
}
$pageFormulaire = "../../formulaireRepas.php" . ($idRepas ? "?id=" . $idRepas : "");

// étape 2 : récupération des champs
$nom = trim((string) ($_POST['nom'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$prixSaisi = trim((string) ($_POST['prix'] ?? ''));
$optionsSaisies = (string) ($_POST['options'] ?? '');
$afficheCarte = ($_POST['afficheCarte'] ?? '') === '1';

// allergènes cochés : on ne garde que des ID qui existent vraiment dans la table
$idAllergenesExistants = array_map('intval', array_column($gestionAllergenes->selectAllergenes(), 'ID_Allergene'));
$allergenes = [];
foreach ((array) ($_POST['allergenes'] ?? []) as $unId) {
    $unId = filter_var($unId, FILTER_VALIDATE_INT);
    if ($unId !== false && in_array($unId, $idAllergenesExistants, true)) {
        $allergenes[] = $unId;
    }
}
$allergenes = array_values(array_unique($allergenes));

$erreurs = [];

// étape 3 : contrôles
if ($nom === '') {
    $erreurs['nom'] = "Indiquez le nom du plat.";
} elseif (mb_strlen($nom) > 60) {
    $erreurs['nom'] = "Le nom ne doit pas dépasser 60 caractères.";
}

if (mb_strlen($description) > 255) {
    $erreurs['description'] = "La description ne doit pas dépasser 255 caractères.";
}

// prix : « 9,50 », « 9.5 » ou « 12 » ; entre 0 et 999,99 €
$prix = str_replace(',', '.', str_replace(' ', '', $prixSaisi));
if (!preg_match('/^[0-9]{1,3}(\.[0-9]{1,2})?$/', $prix)) {
    $erreurs['prix'] = "Prix invalide. Exemple : 9,50";
}

// options : une par ligne, sans lignes vides ni doublons, 6 au maximum, 60 caractères chacune
$options = [];
foreach (preg_split('/\R/', $optionsSaisies) as $uneOption) {
    $uneOption = trim($uneOption);
    if ($uneOption !== '' && !in_array($uneOption, $options, true)) {
        $options[] = $uneOption;
    }
}
if (count($options) > 6) {
    $erreurs['options'] = "6 options au maximum.";
} else {
    foreach ($options as $uneOption) {
        if (mb_strlen($uneOption) > 60) {
            $erreurs['options'] = "Chaque option doit faire 60 caractères au maximum.";
        }
    }
}

// étape 4 : la photo (facultative)
// script/JS/formulaireRepas.js la réduit avant l'envoi, mais on revérifie tout ici :
// le navigateur peut envoyer n'importe quel fichier.
$photo = $_FILES['photo'] ?? null;
$extensionPhoto = null;
$typesAcceptes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

if ($photo && $photo['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($photo['error'] !== UPLOAD_ERR_OK || $photo['size'] > 5 * 1024 * 1024) {
        $erreurs['photo'] = "La photo n'a pas pu être envoyée (5 Mo maximum).";
    } else {
        // le vrai type du fichier, lu dans son contenu (pas dans son nom, facile à truquer)
        $typeReel = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);

        if (!isset($typesAcceptes[$typeReel]) || !getimagesize($photo['tmp_name'])) {
            $erreurs['photo'] = "Ce fichier n'est pas une photo JPG, PNG ou WebP.";
        } else {
            $extensionPhoto = $typesAcceptes[$typeReel];
        }
    }
}

// erreurs : retour au formulaire avec les valeurs saisies
if (!empty($erreurs)) {
    $_SESSION['formulaireRepas'] = [
        'erreurs' => $erreurs + ($photo && $extensionPhoto ? ['photo' => "Pensez à choisir la photo à nouveau."] : []),
        'valeurs' => [
            'nom' => $nom,
            'description' => $description,
            'prix' => $prixSaisi,
            'allergenes' => $allergenes,
            'options' => $optionsSaisies,
            'afficheCarte' => $afficheCarte,
        ],
    ];
    header("Location: " . $pageFormulaire);
    exit;
}

// étape 5 : enregistrement de la photo sous un nom aléatoire
// (jamais le nom envoyé par le navigateur : il pourrait contenir « ../ » ou « .php »)
$cheminPhoto = null;
if ($extensionPhoto) {
    $cheminPhoto = DOSSIER_PHOTOS . 'repas-' . bin2hex(random_bytes(8)) . '.' . $extensionPhoto;

    if (!move_uploaded_file($photo['tmp_name'], dirname(__DIR__, 2) . '/' . $cheminPhoto)) {
        error_log("enregistrementRepas : impossible d'enregistrer la photo dans " . DOSSIER_PHOTOS);
        $cheminPhoto = null;
        Securite::messageAdmin('erreur', "La photo n'a pas pu être enregistrée sur le serveur.");
        header("Location: " . $pageFormulaire);
        exit;
    }
}

// étape 6 : enregistrement en base
if ($repasActuel) {
    $reussi = $gestionRepas->maj_Repas($idRepas, $nom, $description, $prix, $cheminPhoto, $allergenes, $options);

    // nouvelle photo enregistrée : l'ancienne n'est plus utilisée, on efface le fichier
    if ($reussi && $cheminPhoto && !empty($repasActuel['Image']) && $gestionRepas->compterRepas_Image($repasActuel['Image']) === 0) {
        supprimerFichierPhoto($repasActuel['Image']);
    }
    $message = "« " . $nom . " » a été modifié.";
} else {
    $reussi = $gestionRepas->insertionRepas($nom, $description, $prix, $cheminPhoto, $allergenes, $options, $afficheCarte) !== false;
    $message = "« " . $nom . " » a été ajouté" . ($afficheCarte ? " à la carte du jour." : ". Il est masqué : mettez-le à la carte quand vous le cuisinez.");
}

if (!$reussi) {
    // la base a refusé : on efface la photo qui venait d'être enregistrée
    if ($cheminPhoto) {
        supprimerFichierPhoto($cheminPhoto);
    }
    Securite::messageAdmin('erreur', "Le repas n'a pas pu être enregistré. Merci de réessayer.");
    header("Location: " . $pageFormulaire);
    exit;
}

Securite::messageAdmin('succes', $message);
header("Location: ../../gestionRepas.php");
exit;
