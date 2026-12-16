<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1F4D3A">
    <meta name="robots" content="noindex">
    <title>Snack Ti Payet · Mon panier</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php include "module/moduleEnTete.php" ?>

    <main class="pagePanier">

        <a class="lienRetour" href="index.php">‹ Continuer mes achats</a>
        <h1 class="panierTitre">Mon panier</h1>

        <!-- Panier vide -->

        <section class="panierVide" id="panierVide" hidden>
            <p>Votre panier est vide.</p>
            <a class="boutonCarte" href="index.php">Voir la carte du jour</a>
        </section>

        <!-- Lignes du panier (remplies par script/JS/pagePanier.js) -->

        <section class="panierContenu" id="panierContenu" hidden>
            <ul class="listePanier" id="listePanier"></ul>

            <div class="panierTotal">
                <span>Total à régler sur place</span>
                <span class="panierTotalMontant" id="panierTotal">0,00 €</span>
            </div>
            <p class="panierRappel">Paiement en <strong>espèces uniquement</strong>, au retrait de votre commande. Les boissons sont en vente sur place.</p>
        </section>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <script src="script/JS/panier.js"></script>
    <script src="script/JS/pagePanier.js"></script>

</body>

</html>
