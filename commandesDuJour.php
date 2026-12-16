<?php
// Page « Commandes du jour » (gérant, CA-13 et CA-14)
// Commandes du midi puis du soir, dans l'ordre d'arrivée, avec les plats à préparer.
// Le gérant marque chaque commande « Retirée » / « Non retirée » et peut supprimer
// une commande ou toutes d'un coup (à faire chaque matin).
// La page vérifie toute seule l'arrivée de nouvelles commandes (script/JS/commandesDuJour.js).
require_once 'php/BDD/GestionCommandes.php';
require_once 'php/Securite.php';
require_once 'php/outils.php';

Securite::demarrerSession();
Securite::exigerPageAdmin();
$estAdmin = true; // pour le pied de page : pas de lien « Espace gérant »

$connexion = new MaConnexion();
$gestionCommandes = new GestionCommandes($connexion);

$commandes = $gestionCommandes->selectCommandesDuJour();
$compteur = $gestionCommandes->compterCommandesDuJour();

// textes et couleurs des statuts
$statuts = [
    'a_preparer' => ['texte' => 'À préparer', 'classe' => 'pastilleOrange'],
    'retiree' => ['texte' => 'Retirée', 'classe' => 'pastilleVerte'],
    'non_retiree' => ['texte' => 'Non retirée', 'classe' => 'pastilleRouge'],
];

// Fonction qui écrit un bouton de changement de statut (petit formulaire POST avec jeton)
function boutonStatut($idCommande, $statut, $texte)
{
    return '<form action="php/BDD/majStatutCommande.php" method="post">'
        . Securite::champJeton()
        . '<input type="hidden" name="idCommande" value="' . $idCommande . '">'
        . '<input type="hidden" name="statut" value="' . $statut . '">'
        . '<button type="submit" class="boutonAdmin">' . $texte . '</button></form>';
}

// regroupement par créneau
$parCreneau = ['midi' => [], 'soir' => []];
foreach ($commandes as $uneCommande) {
    $parCreneau[$uneCommande['Creneau']][] = $uneCommande;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="robots" content="noindex">
    <title>Snack Ti Payet · Commandes du jour</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php $pageAdmin = 'commandes';
    include "module/moduleEnTeteAdmin.php" ?>

    <!-- data-dernier-id : plus grand numéro de commande affiché, pour détecter les nouvelles -->
    <main class="pageAdmin" id="pageCommandes" data-dernier-id="<?php echo $compteur['dernierId'] ?>">

        <div class="titreAvecBouton">
            <h1 class="panierTitre">Commandes du jour</h1>
            <button type="button" class="boutonAdmin" id="boutonSon" aria-pressed="false">🔔 Activer le son</button>
        </div>
        <p class="formulaireAide"><?php echo ucfirst(dateDuJour()) ?> · <span id="compteurCommandes">
            <?php echo $compteur['nombre'] ?></span> commande(s) reçue(s) · mise à jour automatique chaque minute.</p>

        <?php echo Securite::afficherMessageAdmin() ?>

        <!-- bandeau affiché par le JavaScript quand une nouvelle commande arrive -->
        <p class="alerteNouvelle" id="alerteNouvelle" role="status" hidden>
            Nouvelle commande ! Elle est surlignée dans la liste.
        </p>

        <?php
        if (empty($commandes)) {
            echo '<p class="carteVide">Aucune commande pour le moment aujourd\'hui.</p>';
        }

        foreach ($parCreneau as $creneau => $commandesDuCreneau) {
            if (empty($commandesDuCreneau)) {
                continue;
            }

            echo '
        <section class="sectionCreneau" aria-labelledby="titre-' . $creneau . '">
            <h2 class="formulaireTitre" id="titre-' . $creneau . '">' . ($creneau === 'midi' ? 'Midi' : 'Soir') . ' (' . count($commandesDuCreneau) . ')</h2>
            <ul class="listeCommandes">';

            foreach ($commandesDuCreneau as $uneCommande) {
                $id = (int) $uneCommande['ID_Commande'];
                $statut = $statuts[$uneCommande['Statut']] ?? $statuts['a_preparer'];
                $telephone = Securite::echapper(formatTelephone($uneCommande['Telephone']));
                // lien tel: pour appeler le client d'un geste sur le téléphone du gérant
                $lienTelephone = 'tel:' . Securite::echapper(preg_replace('/\s/', '', $uneCommande['Telephone']));

                // plats de la commande
                $plats = '';
                foreach ($uneCommande['Lignes'] as $uneLigne) {
                    $plats .= '
                        <li><strong>' . (int) $uneLigne['Quantite'] . ' ×</strong> ' . Securite::echapper($uneLigne['Nom_Repas'])
                        . ($uneLigne['Option_Choisie'] ? ' <span class="lignePanierOption">· ' . Securite::echapper($uneLigne['Option_Choisie']) . '</span>' : '') . '</li>';
                }

                // boutons de statut : on propose les deux autres statuts
                $boutons = '';
                if ($uneCommande['Statut'] !== 'retiree') {
                    $boutons .= boutonStatut($id, 'retiree', 'Retirée');
                }
                if ($uneCommande['Statut'] !== 'non_retiree') {
                    $boutons .= boutonStatut($id, 'non_retiree', 'Non retirée');
                }
                if ($uneCommande['Statut'] !== 'a_preparer') {
                    $boutons .= boutonStatut($id, 'a_preparer', 'À préparer');
                }

                echo '
                <li class="commande commande-' . Securite::echapper($uneCommande['Statut']) . '" id="commande-' . $id . '">
                    <div class="commandeHaut">
                        <p class="commandeNumero">n° ' . $id . ' · ' . date('H:i', strtotime($uneCommande['Date_Commande'])) . '</p>
                        <span class="pastille ' . $statut['classe'] . '">' . $statut['texte'] . '</span>
                    </div>
                    <p class="commandeClient">
                        <strong>' . Securite::echapper($uneCommande['Prenom_Client'] . ' ' . $uneCommande['Nom_Client']) . '</strong>
                        <a class="sansCoupure" href="' . $lienTelephone . '">' . $telephone . '</a>
                    </p>
                    <ul class="commandePlats">' . $plats . '
                    </ul>
                    <p class="commandeTotal">Total : <strong>' . formatPrix($uneCommande['Total']) . '</strong></p>
                    <div class="actionsAdmin">
                        ' . $boutons . '
                        <form action="php/BDD/deleteCommande.php" method="post" data-confirmer="Supprimer la commande n° ' . $id . ' ?">
                            ' . Securite::champJeton() . '
                            <input type="hidden" name="idCommande" value="' . $id . '">
                            <button type="submit" class="boutonAdmin boutonAdminDanger">Supprimer</button>
                        </form>
                    </div>
                </li>';
            }

            echo '
            </ul>
        </section>';
        }
        ?>

        <!-- Tout supprimer (recommandé chaque matin avant les nouvelles commandes) -->

        <section class="zoneDanger">
            <h2 class="formulaireTitre">Vider la liste</h2>
            <p class="formulaireAide">Supprime toutes les commandes enregistrées, y compris celles des jours précédents. À faire de préférence chaque matin.</p>
            <form action="php/BDD/deleteCommande.php" method="post" data-confirmer="Supprimer TOUTES les commandes ? Cette action est définitive.">
                <?php echo Securite::champJeton() ?>
                <input type="hidden" name="toutes" value="1">
                <button type="submit" class="boutonAdmin boutonAdminDanger">Tout supprimer</button>
            </form>
        </section>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <script src="script/JS/confirmerAction.js"></script>
    <script src="script/JS/commandesDuJour.js"></script>

</body>

</html>
