<?php
// Page « Gestion des repas » (gérant), d'après la maquette « Mode admin · Mobile / Ordinateur » :
//   - à gauche : le tableau de TOUS les repas (ordre alphabétique), avec photo, statut
//     et le bouton + (mettre à la carte du jour) ou − (retirer de la carte) ;
//   - à droite : le formulaire « Créer un repas », qui devient « Modifier » avec ?id=3 ;
//   - en dessous : ajouter un allergène / supprimer un allergène.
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

$tousLesRepas = $gestionRepas->selectTousLesRepas();
$allergenes = $gestionAllergenes->selectAllergenes(); // déjà triés par ordre alphabétique

$nombreALaCarte = count(array_filter($tousLesRepas, function ($unRepas) {
    return (int) $unRepas['Affiche_Carte'] === 1;
}));

// ------------------------------------------------------------
// Formulaire : création, ou modification si ?id=...
// ------------------------------------------------------------
$idRepas = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$repas = $idRepas ? $gestionRepas->selectRepas_ID($idRepas) : null;

if ($idRepas && !$repas) {
    Securite::messageAdmin('erreur', "Ce repas n'existe plus.");
    header("Location: gestionRepas.php");
    exit;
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
        'options' => implode(', ', array_column($gestionRepas->selectOptions_Repas($idRepas), 'Nom_Option')),
    ];
} else {
    $valeurs = ['nom' => '', 'description' => '', 'prix' => '', 'allergenes' => [], 'options' => ''];
}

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

// Fonction qui écrit une étiquette d'allergène choisi (avec son champ caché et sa croix)
// script/JS/gestionRepas.js crée les mêmes étiquettes quand le gérant en ajoute
function etiquetteAllergene($id, $nom)
{
    return '<li class="etiquetteAllergene">'
        . '<input type="hidden" name="allergenes[]" value="' . (int) $id . '">'
        . Securite::echapper($nom)
        . ' <button type="button" class="boutonRetirerEtiquette" aria-label="Retirer ' . Securite::echapper($nom) . '">×</button>'
        . '</li>';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="robots" content="noindex">
    <title>Snack Ti Payet · Gestion des repas</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php $pageAdmin = 'repas';
    include "module/moduleEnTeteAdmin.php" ?>

    <main class="pageAdmin pageGestion">

        <!-- Partie titre -->

        <div class="gestionIntro">
            <div>
                <p class="carteDate">Gestion du menu</p>
                <h1 class="carteTitre">Gestion des repas</h1>
                <p class="carteHoraires">Tous les repas enregistrés, sans limite de nombre.</p>
            </div>
            <div class="gestionBoutons">
                <a class="boutonSecondaire boutonContour" href="index.php">Voir la carte client</a>
                <a class="boutonCarte" href="gestionRepas.php#formulaireRepas">+ Nouveau repas</a>
            </div>
        </div>

        <?php echo Securite::afficherMessageAdmin() ?>

        <div class="gestionColonnes">

            <!-- Partie tableau de tous les repas -->

            <div class="colonneGauche">
            <section class="carteGestion" aria-labelledby="titreTableau">
                <div class="carteGestionTitre">
                    <h2 class="formulaireTitre" id="titreTableau">Tous les repas</h2>
                    <span class="pastille pastilleOrange"><?php echo $nombreALaCarte ?> à la carte / <?php echo count($tousLesRepas) ?></span>
                </div>

                <table class="tableRepas">
                    <thead>
                        <tr>
                            <th scope="col">Repas</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Client</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (empty($tousLesRepas)) {
                            echo '<tr><td colspan="3" class="tableVide">Aucun repas : créez le premier avec le formulaire.</td></tr>';
                        }

                        foreach ($tousLesRepas as $unRepas) {
                            $id = (int) $unRepas['ID_Repas'];
                            $nom = Securite::echapper($unRepas['Nom_Repas']);
                            $aLaCarte = (int) $unRepas['Affiche_Carte'] === 1;
                            $disponible = (int) $unRepas['Disponible'] === 1;

                            // statut : retiré de la carte, sinon disponible / indisponible
                            if (!$aLaCarte) {
                                $statut = '<span class="pastille pastilleGrise">Retiré</span>';
                            } elseif ($disponible) {
                                $statut = '<span class="pastille pastilleVerte">Disponible</span>';
                            } else {
                                $statut = '<span class="pastille pastilleRouge">Indisponible</span>';
                            }

                            $image = !empty($unRepas['Image'])
                                ? '<img class="tableImage" src="' . Securite::echapper($unRepas['Image']) . '" alt="" width="52" height="40" loading="lazy">'
                                : '<span class="tableImage carteRepasSansImage" aria-hidden="true"></span>';

                            // bouton + (mettre à la carte) ou − (retirer de la carte)
                            $bouton = '
                                <form action="php/BDD/majAfficheCarte.php" method="post">
                                    ' . Securite::champJeton() . '
                                    <input type="hidden" name="idRepas" value="' . $id . '">
                                    <input type="hidden" name="afficheCarte" value="' . ($aLaCarte ? '0' : '1') . '">
                                    <input type="hidden" name="retour" value="gestion">
                                    <button type="submit" class="' . ($aLaCarte ? 'boutonMoinsCarte' : 'boutonPlusCarte') . '"
                                        aria-label="' . ($aLaCarte ? 'Retirer ' . $nom . ' de la carte du jour' : 'Mettre ' . $nom . ' à la carte du jour') . '">'
                                        . ($aLaCarte ? '−' : '+') . '</button>
                                </form>';

                            echo '
                        <tr id="repas-' . $id . '"' . ($id === $idRepas ? ' class="ligneEnModification"' : '') . '>
                            <td>
                                <a class="tableRepasNom" href="gestionRepas.php?id=' . $id . '#formulaireRepas" title="Modifier ' . $nom . '">
                                    ' . $image . '
                                    <span>
                                        <strong>' . $nom . '</strong>
                                        <span class="tablePrix">' . formatPrix($unRepas['Prix']) . '</span>
                                    </span>
                                </a>
                            </td>
                            <td>' . $statut . '</td>
                            <td>' . $bouton . '</td>
                        </tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </section>
            <p class="formulaireAide legendeTableau">Appuyez sur + pour afficher un repas côté client, ou sur − pour le retirer de la carte. Touchez un repas pour le modifier.</p>
            </div>

            <div class="colonneDroite">

                <!-- Partie formulaire : créer / modifier un repas -->

                <section class="carteGestion" id="formulaireRepas" aria-labelledby="titreFormulaire">
                    <h2 class="formulaireTitre" id="titreFormulaire"><?php echo $repas ? 'Modifier « ' . Securite::echapper($repas['Nom_Repas']) . ' »' : 'Créer un repas' ?></h2>
                    <p class="formulaireAide"><?php echo $repas ? 'Les commandes déjà passées ne changent pas.' : 'Enregistrez-le dans le catalogue pour le réutiliser.' ?></p>

                    <?php
                    if (!empty($erreurs['general'])) {
                        echo '<p class="alerteErreur" role="alert">' . Securite::echapper($erreurs['general']) . '</p>';
                    }
                    ?>

                    <!-- enctype multipart/form-data : obligatoire pour envoyer une photo -->
                    <form class="formulaireRepas" id="formulaireRepasChamps" action="php/BDD/enregistrementRepas.php" method="post" enctype="multipart/form-data" novalidate>
                        <?php echo Securite::champJeton() ?>
                        <?php echo $repas ? '<input type="hidden" name="idRepas" value="' . (int) $repas['ID_Repas'] . '">' : '' ?>

                        <div class="champsNomPrix">
                            <div class="champ">
                                <label for="nom">Nom du plat</label>
                                <input type="text" id="nom" name="nom" maxlength="60" placeholder="Ex. Cari camarons" required value="<?php echo Securite::echapper($valeurs['nom']) ?>" <?php echo attributErreur($erreurs, 'nom') ?>>
                                <?php echo erreurChamp($erreurs, 'nom') ?>
                            </div>
                            <div class="champ champPrix">
                                <label for="prix">Prix</label>
                                <input type="text" id="prix" name="prix" inputmode="decimal" maxlength="6" placeholder="0,00 €" required value="<?php echo Securite::echapper($valeurs['prix']) ?>" <?php echo attributErreur($erreurs, 'prix') ?>>
                                <?php echo erreurChamp($erreurs, 'prix') ?>
                            </div>
                        </div>

                        <div class="champ">
                            <label for="description">Description</label>
                            <input type="text" id="description" name="description" maxlength="255" placeholder="Décrivez le plat en quelques mots" value="<?php echo Securite::echapper($valeurs['description']) ?>" <?php echo attributErreur($erreurs, 'description') ?>>
                            <?php echo erreurChamp($erreurs, 'description') ?>
                        </div>

                        <!-- Photo : le vrai champ fichier est caché, le bouton « Choisir une image » l'ouvre -->
                        <div class="champ">
                            <div class="champPhoto">
                                <span class="champLibelle">Photo du plat</span>
                                <label class="boutonSecondaire boutonContour boutonPetit" for="photo">Choisir une image</label>
                                <input class="champFichierCache" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" <?php echo attributErreur($erreurs, 'photo') ?>>
                            </div>
                            <img class="apercuPhoto" id="apercuPhoto" alt="Aperçu de la photo" width="800" height="600"
                                src="<?php echo $repas && !empty($repas['Image']) ? Securite::echapper($repas['Image']) : '' ?>"
                                <?php echo $repas && !empty($repas['Image']) ? '' : 'hidden' ?>>
                            <p class="formulaireAide" id="infoPhoto"><?php echo $repas ? 'Laissez vide pour garder la photo actuelle.' : 'JPG, PNG ou WebP, réduite automatiquement.' ?></p>
                            <?php echo erreurChamp($erreurs, 'photo') ?>
                        </div>

                        <!-- Allergènes : liste déroulante (A → Z) + bouton « + » qui ajoute une étiquette -->
                        <div class="champ">
                            <label for="choixAllergene">Allergènes</label>
                            <div class="champAvecBouton">
                                <select id="choixAllergene">
                                    <option value="">Choisir un allergène</option>
                                    <?php
                                    foreach ($allergenes as $unAllergene) {
                                        $id = (int) $unAllergene['ID_Allergene'];
                                        echo '<option value="' . $id . '"' . (in_array($id, $valeurs['allergenes'], true) ? ' disabled' : '') . '>'
                                            . Securite::echapper($unAllergene['Nom_Allergene']) . '</option>';
                                    }
                                    ?>
                                </select>
                                <button type="button" class="boutonSecondaire boutonContour boutonCarre" id="boutonAjouterAllergene" aria-label="Ajouter l'allergène choisi">+</button>
                            </div>
                            <p class="formulaireAide">La liste contient les allergènes enregistrés. Appuyez sur + pour en sélectionner un autre.</p>
                            <ul class="listeEtiquettes" id="allergenesChoisis" aria-label="Allergènes du plat">
                                <?php
                                // étiquettes des allergènes déjà choisis, dans l'ordre alphabétique de la liste
                                foreach ($allergenes as $unAllergene) {
                                    if (in_array((int) $unAllergene['ID_Allergene'], $valeurs['allergenes'], true)) {
                                        echo etiquetteAllergene($unAllergene['ID_Allergene'], $unAllergene['Nom_Allergene']);
                                    }
                                }
                                ?>
                            </ul>
                        </div>

                        <div class="champ">
                            <label for="options">Options</label>
                            <input type="text" id="options" name="options" maxlength="400" placeholder="Ex. Avec piment, Sans piment" value="<?php echo Securite::echapper($valeurs['options']) ?>" <?php echo attributErreur($erreurs, 'options') ?>>
                            <p class="formulaireAide">Séparez les options par une virgule. Le client en choisira une.</p>
                            <?php echo erreurChamp($erreurs, 'options') ?>
                        </div>

                        <button type="submit" class="boutonCarte boutonLarge" id="boutonEnregistrer"><?php echo $repas ? 'Enregistrer les modifications' : 'Enregistrer le repas' ?></button>
                    </form>

                    <?php
                    // en modification : annuler, ou supprimer le repas
                    if ($repas) {
                        echo '
                    <div class="actionsModification">
                        <a class="boutonSecondaire boutonContour" href="gestionRepas.php">Annuler</a>
                        <form action="php/BDD/deleteRepas.php" method="post" data-confirmer="Supprimer définitivement « ' . Securite::echapper($repas['Nom_Repas']) . ' » ? Les commandes déjà passées restent intactes.">
                            ' . Securite::champJeton() . '
                            <input type="hidden" name="idRepas" value="' . (int) $repas['ID_Repas'] . '">
                            <button type="submit" class="boutonAdmin boutonAdminDanger">Supprimer ce repas</button>
                        </form>
                    </div>';
                    }
                    ?>
                </section>

                <!-- Partie allergènes : ajouter / supprimer -->

                <section class="carteGestion" aria-labelledby="titreAjoutAllergene">
                    <h2 class="formulaireTitre" id="titreAjoutAllergene">Ajouter un allergène</h2>
                    <p class="formulaireAide">Il apparaîtra dans la liste déroulante des repas.</p>
                    <form class="formulaireLigne" action="php/BDD/insertionAllergene.php" method="post">
                        <?php echo Securite::champJeton() ?>
                        <div class="champ">
                            <label for="nomAllergene">Nom de l'allergène</label>
                            <div class="champAvecBouton">
                                <input type="text" id="nomAllergene" name="nomAllergene" maxlength="50" placeholder="Ex. Céleri" required>
                                <button type="submit" class="boutonSecondaire boutonContour">Enregistrer</button>
                            </div>
                        </div>
                    </form>

                    <hr class="separateur">

                    <h2 class="formulaireTitre" id="titreSuppressionAllergene">Supprimer un allergène</h2>
                    <form class="formulaireLigne" action="php/BDD/deleteAllergene.php" method="post" data-confirmer="Supprimer cet allergène ?">
                        <?php echo Securite::champJeton() ?>
                        <div class="champ">
                            <label for="idAllergene">Allergène enregistré</label>
                            <div class="champAvecBouton">
                                <select id="idAllergene" name="idAllergene" required>
                                    <option value="">Choisir un allergène</option>
                                    <?php
                                    // un allergène utilisé par un repas est affiché mais ne peut pas être choisi
                                    foreach ($allergenes as $unAllergene) {
                                        $nombre = (int) $unAllergene['Nombre_Repas'];
                                        echo '<option value="' . (int) $unAllergene['ID_Allergene'] . '"' . ($nombre > 0 ? ' disabled' : '') . '>'
                                            . Securite::echapper($unAllergene['Nom_Allergene'])
                                            . ($nombre > 0 ? ' (utilisé par ' . $nombre . ' repas)' : '') . '</option>';
                                    }
                                    ?>
                                </select>
                                <button type="submit" class="boutonAdmin boutonAdminDanger">Supprimer</button>
                            </div>
                        </div>
                    </form>
                    <p class="formulaireAide">La suppression est bloquée si l'allergène est utilisé dans un repas.</p>
                </section>

                <!-- Partie mot de passe du gérant -->

                <section class="carteGestion" aria-labelledby="titreMotDePasse">
                    <h2 class="formulaireTitre" id="titreMotDePasse">Mot de passe du gérant</h2>
                    <p class="formulaireAide">Au moins 10 caractères. Une phrase facile à retenir fait un bon mot de passe, ex. « Cari-camarons-le-vendredi ».</p>
                    <form class="formulaireRepas" action="php/BDD/majMotDePasse.php" method="post">
                        <?php echo Securite::champJeton() ?>
                        <div class="champ">
                            <label for="motDePasseActuel">Mot de passe actuel</label>
                            <input type="password" id="motDePasseActuel" name="motDePasseActuel" autocomplete="current-password" required>
                        </div>
                        <div class="champ">
                            <label for="nouveauMotDePasse">Nouveau mot de passe</label>
                            <input type="password" id="nouveauMotDePasse" name="nouveauMotDePasse" autocomplete="new-password" minlength="10" maxlength="72" required>
                        </div>
                        <div class="champ">
                            <label for="confirmationMotDePasse">Nouveau mot de passe (encore une fois)</label>
                            <input type="password" id="confirmationMotDePasse" name="confirmationMotDePasse" autocomplete="new-password" minlength="10" maxlength="72" required>
                        </div>
                        <button type="submit" class="boutonSecondaire boutonContour">Changer le mot de passe</button>
                    </form>
                </section>

            </div>
        </div>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <script src="script/JS/confirmerAction.js"></script>
    <script src="script/JS/gestionRepas.js"></script>

</body>

</html>
