<?php
require_once 'php/BDD/GestionRepas.php';
require_once 'php/Securite.php';
require_once 'php/outils.php';

$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);

$repasCarte = $gestionRepas->selectRepasCarte();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Carte du jour du Snack Ti Payet : commandez vos caris en ligne et payez en espèces au retrait.">
    <meta name="theme-color" content="#1F4D3A">
    <title>Snack Ti Payet · Carte du jour</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php include "module/moduleEnTete.php" ?>

    <main class="pageCarte">

        <!-- Partie titre et horaires -->

        <section class="carteIntro">
            <p class="carteDate"><?php echo dateDuJour() ?></p>
            <h1 class="carteTitre">Carte du jour</h1>
            <p class="carteHoraires">
                Commandes en ligne de <strong>9 h à 11 h</strong> pour le midi
                et de <strong>16 h à 19 h</strong> pour le soir.
            </p>
        </section>

        <!-- Partie liste des repas -->

        <section class="listeRepas" aria-label="Repas du jour">
            <?php
            if (empty($repasCarte)) {
                echo '<p class="carteVide">Pas de repas à la carte pour le moment. Revenez un peu plus tard !</p>';
            }

            foreach ($repasCarte as $unRepas) {
                $nom = Securite::echapper($unRepas['Nom_Repas']);
                $disponible = (int) $unRepas['Disponible'] === 1;

                // photo du repas, ou un cadre vide si le gérant n'en a pas encore mis
                if (!empty($unRepas['Image'])) {
                    $image = '<img class="carteRepasImage" src="' . Securite::echapper($unRepas['Image']) . '" alt="' . $nom . '" width="800" height="600" loading="lazy">';
                } else {
                    $image = '<div class="carteRepasImage carteRepasSansImage" aria-hidden="true"></div>';
                }

                echo '
                <article class="carteRepas' . ($disponible ? '' : ' carteRepasIndisponible') . '">
                    <div class="carteRepasImageContainer">
                        ' . $image . '
                        ' . ($disponible ? '' : '<span class="badgeIndisponible">Indisponible</span>') . '
                    </div>
                    <div class="carteRepasContenu">
                        <h2 class="carteRepasNom">' . $nom . '</h2>
                        <p class="carteRepasDescription">' . Securite::echapper($unRepas['Description']) . '</p>
                        <div class="carteRepasBas">
                            <p class="carteRepasPrix">' . formatPrix($unRepas['Prix']) . '</p>
                            <button type="button" class="boutonCarte" data-id-repas="' . (int) $unRepas['ID_Repas'] . '"' . ($disponible ? '' : ' disabled') . '>
                                ' . ($disponible ? 'Choisir' : 'Épuisé') . '
                            </button>
                        </div>
                    </div>
                </article>';
            }
            ?>
        </section>

    </main>

    <?php include "module/moduleFooter.php" ?>

</body>

</html>
