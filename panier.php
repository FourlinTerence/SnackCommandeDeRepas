<?php
require_once 'php/Securite.php';
require_once 'php/Creneau.php';

Securite::demarrerSession();

// erreurs et valeurs renvoyées par php/BDD/insertionCommande.php (affichées une seule fois)
$formulaire = $_SESSION['formulaireCommande'] ?? ['erreurs' => [], 'valeurs' => []];
unset($_SESSION['formulaireCommande']);

$erreurs = $formulaire['erreurs'];
$valeurs = $formulaire['valeurs'];

// Fonction qui écrit le message d'erreur d'un champ (rien si le champ est correct)
function erreurChamp($erreurs, $champ)
{
    if (empty($erreurs[$champ])) {
        return '';
    }
    return '<p class="champErreur" id="erreur-' . $champ . '">' . Securite::echapper($erreurs[$champ]) . '</p>';
}

// Fonction qui écrit les attributs d'un champ : valeur déjà saisie + lien vers l'erreur
function attributsChamp($erreurs, $valeurs, $champ)
{
    $attributs = ' value="' . Securite::echapper($valeurs[$champ] ?? '') . '"';
    if (!empty($erreurs[$champ])) {
        $attributs .= ' aria-invalid="true" aria-describedby="erreur-' . $champ . '"';
    }
    return $attributs;
}

$commandesOuvertes = Creneau::estOuvert();
?>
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

        <?php
        // erreur générale (plat épuisé, page expirée, commandes fermées...)
        if (!empty($erreurs['general'])) {
            echo '<p class="alerteErreur" role="alert">' . Securite::echapper($erreurs['general']) . '</p>';
        }
        ?>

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

            <?php if ($commandesOuvertes) { ?>

                <!-- Formulaire de commande : nom, prénom, téléphone (CA-06, CA-07) -->

                <form class="formulaireCommande" id="formulaireCommande" action="php/BDD/insertionCommande.php" method="post" novalidate>
                    <h2 class="formulaireTitre">Vos coordonnées</h2>
                    <p class="formulaireAide">Pour préparer votre commande et vous appeler si besoin. Pas de compte à créer.</p>

                    <?php echo Securite::champJeton() ?>
                    <input type="hidden" name="panier" id="champPanier">

                    <!-- champ piège anti-robot : caché aux clients, laissé vide par eux -->
                    <div class="champPiege" aria-hidden="true">
                        <label for="siteWeb">Ne pas remplir ce champ</label>
                        <input type="text" id="siteWeb" name="siteWeb" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="champ">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" maxlength="50" autocomplete="family-name" required<?php echo attributsChamp($erreurs, $valeurs, 'nom') ?>>
                        <?php echo erreurChamp($erreurs, 'nom') ?>
                    </div>

                    <div class="champ">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="prenom" maxlength="50" autocomplete="given-name" required<?php echo attributsChamp($erreurs, $valeurs, 'prenom') ?>>
                        <?php echo erreurChamp($erreurs, 'prenom') ?>
                    </div>

                    <div class="champ">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" maxlength="20" autocomplete="tel" inputmode="tel" placeholder="0692 12 34 56" required<?php echo attributsChamp($erreurs, $valeurs, 'telephone') ?>>
                        <?php echo erreurChamp($erreurs, 'telephone') ?>
                    </div>

                    <p class="mentionDonnees">
                        Vos nom, prénom et téléphone servent uniquement à préparer et à vous remettre votre commande.
                        Ils ne sont transmis à personne et sont supprimés au bout de 30 jours.
                    </p>

                    <button type="submit" class="boutonCarte boutonLarge" id="boutonValider">Valider ma commande</button>
                </form>

            <?php } else { ?>

                <!-- Commandes fermées (CA-08) : pas de formulaire -->

                <section class="commandesFermees" role="status">
                    <h2 class="formulaireTitre"><?php echo Creneau::texteEtat() ?></h2>
                    <p>Les commandes en ligne sont possibles <?php echo Creneau::texteHoraires() ?>.</p>
                    <p>Votre panier reste gardé sur cet appareil : vous pourrez le valider dès l'ouverture.</p>
                </section>

            <?php } ?>
        </section>

    </main>

    <?php include "module/moduleFooter.php" ?>

    <script src="script/JS/panier.js"></script>
    <script src="script/JS/pagePanier.js"></script>

</body>

</html>
