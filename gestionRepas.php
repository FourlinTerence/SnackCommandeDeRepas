<?php
// Page « Gérer les repas » (gérant) : toutes les fiches, à la carte ou masquées,
// pour les remettre sur la carte (réutilisation, CA-11), les modifier ou les supprimer.
// En bas : la liste des allergènes.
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
$allergenes = $gestionAllergenes->selectAllergenes();

// Fonction qui écrit un petit formulaire POST d'une seule action (avec jeton)
//   $champs : champs cachés, ex. ['idRepas' => 3, 'disponible' => 0]
function formulaireAction($action, $champs, $texte, $classe = 'boutonAdmin', $confirmation = '')
{
    $html = '<form action="php/BDD/' . $action . '" method="post"'
        . ($confirmation !== '' ? ' data-confirmer="' . Securite::echapper($confirmation) . '"' : '') . '>'
        . Securite::champJeton();
    foreach ($champs as $nom => $valeur) {
        $html .= '<input type="hidden" name="' . $nom . '" value="' . Securite::echapper($valeur) . '">';
    }
    return $html . '<button type="submit" class="' . $classe . '">' . $texte . '</button></form>';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="robots" content="noindex">
    <title>Snack Ti Payet · Gérer les repas</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php include "module/moduleEnTete.php" ?>
    <?php $pageAdmin = 'repas';
    include "module/moduleBarreAdmin.php" ?>

    <main class="pageAdmin">

        <h1 class="panierTitre">Gérer les repas</h1>
        <?php echo Securite::afficherMessageAdmin() ?>

        <!-- Partie fiches repas -->

        <section aria-labelledby="titreFiches">
            <div class="titreAvecBouton">
                <h2 class="formulaireTitre" id="titreFiches">Fiches repas (<?php echo count($tousLesRepas) ?>)</h2>
                <a class="boutonCarte" href="formulaireRepas.php">+ Ajouter un plat</a>
            </div>
            <p class="formulaireAide">Les repas « masqués » ne sont pas sur la carte du jour : remettez-les en un clic quand vous les cuisinez à nouveau.</p>

            <ul class="listeFiches">
                <?php
                if (empty($tousLesRepas)) {
                    echo '<li class="carteVide">Aucun repas pour le moment. Commencez par « + Ajouter un plat ».</li>';
                }

                foreach ($tousLesRepas as $unRepas) {
                    $idRepas = (int) $unRepas['ID_Repas'];
                    $nom = Securite::echapper($unRepas['Nom_Repas']);
                    $aLaCarte = (int) $unRepas['Affiche_Carte'] === 1;
                    $disponible = (int) $unRepas['Disponible'] === 1;

                    $image = !empty($unRepas['Image'])
                        ? '<img class="ficheImage" src="' . Securite::echapper($unRepas['Image']) . '" alt="" width="96" height="72" loading="lazy">'
                        : '<div class="ficheImage carteRepasSansImage" aria-hidden="true"></div>';

                    echo '
                <li class="fiche' . ($aLaCarte ? '' : ' ficheMasquee') . '">
                    <div class="ficheHaut">
                        ' . $image . '
                        <div class="ficheInfos">
                            <p class="lignePanierNom">' . $nom . '</p>
                            <p class="ficheEtats">
                                <span class="pastille ' . ($aLaCarte ? 'pastilleVerte' : 'pastilleGrise') . '">' . ($aLaCarte ? 'À la carte' : 'Masqué') . '</span>
                                ' . ($disponible ? '' : '<span class="pastille pastilleRouge">Indisponible</span>') . '
                            </p>
                            <p class="fichePrix">' . formatPrix($unRepas['Prix']) . '</p>
                        </div>
                    </div>
                    <div class="actionsAdmin">
                        <a class="boutonAdmin" href="formulaireRepas.php?id=' . $idRepas . '">Modifier</a>
                        ' . formulaireAction('majAfficheCarte.php', ['idRepas' => $idRepas, 'afficheCarte' => $aLaCarte ? 0 : 1, 'retour' => 'gestion'],
                            $aLaCarte ? 'Masquer' : 'Mettre à la carte', $aLaCarte ? 'boutonAdmin' : 'boutonAdmin boutonAdminPrincipal') . '
                        ' . formulaireAction('majDisponibilite.php', ['idRepas' => $idRepas, 'disponible' => $disponible ? 0 : 1, 'retour' => 'gestion'],
                            $disponible ? 'Mettre indisponible' : 'Remettre disponible') . '
                        ' . formulaireAction('deleteRepas.php', ['idRepas' => $idRepas], 'Supprimer', 'boutonAdmin boutonAdminDanger',
                            'Supprimer définitivement « ' . $unRepas['Nom_Repas'] . ' » ? Les commandes déjà passées restent intactes.') . '
                    </div>
                </li>';
                }
                ?>
            </ul>
        </section>

        <!-- Partie allergènes -->

        <section class="sectionAllergenes" aria-labelledby="titreAllergenes">
            <h2 class="formulaireTitre" id="titreAllergenes">Allergènes</h2>
            <p class="formulaireAide">Un allergène utilisé par un repas ne peut pas être supprimé : retirez-le d'abord des repas concernés.</p>

            <ul class="listeAllergenesAdmin">
                <?php
                foreach ($allergenes as $unAllergene) {
                    $nombre = (int) $unAllergene['Nombre_Repas'];
                    echo '
                <li class="allergeneAdmin">
                    <span>' . Securite::echapper($unAllergene['Nom_Allergene']) . ' <span class="allergeneNombre">(' . $nombre . ' repas)</span></span>
                    ' . ($nombre === 0
                        ? formulaireAction('deleteAllergene.php', ['idAllergene' => (int) $unAllergene['ID_Allergene']], '×', 'boutonSupprimerAllergene',
                            'Supprimer l\'allergène « ' . $unAllergene['Nom_Allergene'] . ' » ?')
                        : '') . '
                </li>';
                }
                ?>
            </ul>

            <form class="formulaireAjoutAllergene" action="php/BDD/insertionAllergene.php" method="post">
                <?php echo Securite::champJeton() ?>
                <div class="champ">
                    <label for="nomAllergene">Nouvel allergène</label>
                    <input type="text" id="nomAllergene" name="nomAllergene" maxlength="50" required>
                </div>
                <button type="submit" class="boutonCarte">Ajouter</button>
            </form>
        </section>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <script src="script/JS/confirmerAction.js"></script>

</body>

</html>
