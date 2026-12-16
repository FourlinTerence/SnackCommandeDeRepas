<?php
require_once 'php/BDD/GestionCommandes.php';
require_once 'php/Securite.php';
require_once 'php/outils.php';

Securite::demarrerSession();

// on n'affiche que la commande que ce navigateur vient de passer (gardée en session)
$idCommande = $_SESSION['derniereCommande'] ?? null;
if (!$idCommande) {
    header("Location: index.php");
    exit;
}

$connexion = new MaConnexion();
$gestionCommandes = new GestionCommandes($connexion);

$commande = $gestionCommandes->selectCommande_ID($idCommande);
if (!$commande) {
    // commande supprimée entre-temps par le gérant
    unset($_SESSION['derniereCommande']);
    header("Location: index.php");
    exit;
}
$lignes = $gestionCommandes->selectLignes_Commande($idCommande);

$moment = $commande['Creneau'] === 'midi' ? 'ce midi' : 'ce soir';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="robots" content="noindex">
    <title>Snack Ti Payet · Commande confirmée</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php include "module/moduleEnTete.php" ?>

    <main class="pagePanier">

        <!-- Partie confirmation (CA-09) -->

        <section class="confirmation" role="status">
            <p class="confirmationIcone" aria-hidden="true">✓</p>
            <h1 class="panierTitre">Commande enregistrée&nbsp;!</h1>
            <p>
                Merci <?php echo Securite::echapper($commande['Prenom_Client']) ?>, votre commande
                <strong>n° <?php echo (int) $commande['ID_Commande'] ?></strong> est bien prise en compte.
                Elle sera prête au snack <strong><?php echo $moment ?></strong>.
            </p>
        </section>

        <!-- Partie récapitulatif -->

        <section class="recapitulatif" aria-labelledby="titreRecap">
            <h2 class="formulaireTitre" id="titreRecap">Récapitulatif</h2>

            <ul class="listeRecap">
                <?php
                foreach ($lignes as $uneLigne) {
                    echo '
                    <li class="ligneRecap">
                        <span>
                            <strong>' . (int) $uneLigne['Quantite'] . ' × ' . Securite::echapper($uneLigne['Nom_Repas']) . '</strong>'
                            . ($uneLigne['Option_Choisie'] ? '<br><span class="lignePanierOption">' . Securite::echapper($uneLigne['Option_Choisie']) . '</span>' : '') . '
                        </span>
                        <span>' . formatPrix($uneLigne['Prix_Unitaire'] * $uneLigne['Quantite']) . '</span>
                    </li>';
                }
                ?>
            </ul>

            <div class="panierTotal">
                <span>Total à régler sur place</span>
                <span class="panierTotalMontant"><?php echo formatPrix($commande['Total']) ?></span>
            </div>

            <p class="recapClient">
                Au nom de <strong><?php echo Securite::echapper($commande['Prenom_Client'] . ' ' . $commande['Nom_Client']) ?></strong>
                · <span class="sansCoupure"><?php echo Securite::echapper(formatTelephone($commande['Telephone'])) ?></span>
            </p>
        </section>

        <p class="panierRappel">
            Paiement en <strong>espèces uniquement</strong> au retrait. Pensez à donner votre nom au comptoir.
            Les boissons sont en vente sur place.
        </p>

        <a class="boutonCarte boutonLarge" href="index.php">Retour à la carte</a>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <!-- la commande est enregistrée : on vide le panier du navigateur -->
    <script src="script/JS/panier.js"></script>
    <script src="script/JS/confirmation.js"></script>

</body>

</html>
