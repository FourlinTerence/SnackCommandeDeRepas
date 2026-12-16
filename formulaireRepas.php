<?php
// Page « Ajouter un plat » / « Modifier un plat » (gérant)
//   formulaireRepas.php        : nouveau plat
//   formulaireRepas.php?id=3   : modification du repas n° 3
require_once 'php/BDD/GestionRepas.php';
require_once 'php/BDD/GestionAllergenes.php';
require_once 'php/Securite.php';
require_once 'php/outils.php';

Securite::demarrerSession();
Securite::exigerPageAdmin();
$estAdmin = true; // pour le pied de page : pas de lien « Espace gérant »

$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);
$gestionAllergenes = new GestionAllergenes($connexion);

// modification ou ajout ?
$idRepas = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$repas = null;

if ($idRepas) {
    $repas = $gestionRepas->selectRepas_ID($idRepas);
    if (!$repas) {
        Securite::messageAdmin('erreur', "Ce repas n'existe plus.");
        header("Location: gestionRepas.php");
        exit;
    }
}

// valeurs du formulaire : celles renvoyées après une erreur, sinon celles du repas, sinon vides
$formulaire = $_SESSION['formulaireRepas'] ?? null;
unset($_SESSION['formulaireRepas']);
$erreurs = $formulaire['erreurs'] ?? [];

if ($formulaire) {
    $valeurs = $formulaire['valeurs'];
} elseif ($repas) {
    $valeurs = [
        'nom' => $repas['Nom_Repas'],
        'description' => $repas['Description'] ?? '',
        'prix' => number_format((float) $repas['Prix'], 2, ',', ''),
        'allergenes' => array_map('intval', array_column($gestionRepas->selectAllergenes_Repas($idRepas), 'ID_Allergene')),
        'options' => implode("\n", array_column($gestionRepas->selectOptions_Repas($idRepas), 'Nom_Option')),
        'afficheCarte' => (int) $repas['Affiche_Carte'] === 1,
    ];
} else {
    $valeurs = ['nom' => '', 'description' => '', 'prix' => '', 'allergenes' => [], 'options' => '', 'afficheCarte' => true];
}

$allergenes = $gestionAllergenes->selectAllergenes();
$titre = $repas ? 'Modifier « ' . $repas['Nom_Repas'] . ' »' : 'Ajouter un plat';

// Fonction qui écrit le message d'erreur d'un champ (rien si le champ est correct)
function erreurChamp($erreurs, $champ)
{
    if (empty($erreurs[$champ])) {
        return '';
    }
    return '<p class="champErreur" id="erreur-' . $champ . '">' . Securite::echapper($erreurs[$champ]) . '</p>';
}

// Fonction qui ajoute aria-invalid sur un champ en erreur
function attributErreur($erreurs, $champ)
{
    return empty($erreurs[$champ]) ? '' : ' aria-invalid="true" aria-describedby="erreur-' . $champ . '"';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="robots" content="noindex">
    <title>Snack Ti Payet · <?php echo Securite::echapper($titre) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php include "module/moduleEnTete.php" ?>
    <?php $pageAdmin = $repas ? '' : 'formulaire';
    include "module/moduleBarreAdmin.php" ?>

    <main class="pageAdmin pageFormulaire">

        <a class="lienRetour" href="gestionRepas.php">‹ Gérer les repas</a>
        <h1 class="panierTitre"><?php echo Securite::echapper($titre) ?></h1>
        <?php echo Securite::afficherMessageAdmin() ?>

        <?php
        if (!empty($erreurs['general'])) {
            echo '<p class="alerteErreur" role="alert">' . Securite::echapper($erreurs['general']) . '</p>';
        }
        ?>

        <!-- enctype multipart/form-data : obligatoire pour envoyer une photo -->
        <form class="formulaireCommande formulaireRepas" id="formulaireRepas" action="php/BDD/enregistrementRepas.php" method="post" enctype="multipart/form-data" novalidate>
            <?php echo Securite::champJeton() ?>
            <?php echo $repas ? '<input type="hidden" name="idRepas" value="' . (int) $repas['ID_Repas'] . '">' : '' ?>

            <div class="champ">
                <label for="nom">Nom du plat</label>
                <input type="text" id="nom" name="nom" maxlength="60" required value="<?php echo Securite::echapper($valeurs['nom']) ?>" <?php echo attributErreur($erreurs, 'nom') ?>>
                <?php echo erreurChamp($erreurs, 'nom') ?>
            </div>

            <div class="champ">
                <label for="description">Description <span class="champFacultatif">(facultatif)</span></label>
                <textarea id="description" name="description" maxlength="255" rows="3" <?php echo attributErreur($erreurs, 'description') ?>><?php echo Securite::echapper($valeurs['description']) ?></textarea>
                <?php echo erreurChamp($erreurs, 'description') ?>
            </div>

            <div class="champ champPrix">
                <label for="prix">Prix (€)</label>
                <input type="text" id="prix" name="prix" inputmode="decimal" maxlength="6" placeholder="9,50" required value="<?php echo Securite::echapper($valeurs['prix']) ?>" <?php echo attributErreur($erreurs, 'prix') ?>>
                <?php echo erreurChamp($erreurs, 'prix') ?>
            </div>

            <!-- Photo : réduite dans le navigateur avant l'envoi (script/JS/formulaireRepas.js) -->
            <div class="champ">
                <label for="photo">Photo <?php echo $repas ? '<span class="champFacultatif">(laisser vide pour garder la photo actuelle)</span>' : '<span class="champFacultatif">(facultatif)</span>' ?></label>
                <img class="apercuPhoto" id="apercuPhoto" alt="Aperçu de la photo" width="800" height="600"
                    src="<?php echo $repas && !empty($repas['Image']) ? Securite::echapper($repas['Image']) : '' ?>"
                    <?php echo $repas && !empty($repas['Image']) ? '' : 'hidden' ?>>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" <?php echo attributErreur($erreurs, 'photo') ?>>
                <p class="formulaireAide" id="infoPhoto">JPG, PNG ou WebP. La photo est réduite automatiquement.</p>
                <?php echo erreurChamp($erreurs, 'photo') ?>
            </div>

            <fieldset class="champ champGroupe">
                <legend>Allergènes</legend>
                <div class="listeCases">
                    <?php
                    foreach ($allergenes as $unAllergene) {
                        $id = (int) $unAllergene['ID_Allergene'];
                        $coche = in_array($id, $valeurs['allergenes'], true);
                        echo '
                    <label class="option">
                        <input type="checkbox" name="allergenes[]" value="' . $id . '"' . ($coche ? ' checked' : '') . '>
                        ' . Securite::echapper($unAllergene['Nom_Allergene']) . '
                    </label>';
                    }
                    ?>
                </div>
                <p class="formulaireAide">Un allergène manque ? Ajoutez-le en bas de la page « Gérer les repas ».</p>
            </fieldset>

            <div class="champ">
                <label for="options">Options proposées au client <span class="champFacultatif">(une par ligne, 6 au maximum)</span></label>
                <textarea id="options" name="options" rows="3" placeholder="Avec piment&#10;Sans piment" <?php echo attributErreur($erreurs, 'options') ?>><?php echo Securite::echapper($valeurs['options']) ?></textarea>
                <?php echo erreurChamp($erreurs, 'options') ?>
            </div>

            <?php
            // à l'ajout seulement : le plat peut aller directement sur la carte du jour
            // (en modification, on utilise « Masquer / Mettre à la carte »)
            if (!$repas) {
                echo '
            <label class="option">
                <input type="checkbox" name="afficheCarte" value="1"' . (!empty($valeurs['afficheCarte']) ? ' checked' : '') . '>
                Mettre ce plat sur la carte du jour
            </label>';
            }
            ?>

            <button type="submit" class="boutonCarte boutonLarge" id="boutonEnregistrer"><?php echo $repas ? 'Enregistrer les modifications' : 'Ajouter le plat' ?></button>
        </form>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <script src="script/JS/formulaireRepas.js"></script>

</body>

</html>
