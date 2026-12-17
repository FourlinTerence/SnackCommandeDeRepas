<?php
require_once 'php/BDD/GestionRepas.php';
require_once 'php/Securite.php';
require_once 'php/Creneau.php';
require_once 'php/outils.php';

Securite::demarrerSession();

// Mode administrateur : même page, avec des boutons en plus (rendus seulement ici, côté serveur)
$estAdmin = Securite::estAdmin();

// fenêtre « Espace gérant » : ouverte au chargement si on vient du lien ?connexion=1
// ou d'un mot de passe faux (message gardé en session par php/BDD/connexionAdmin.php)
$erreurConnexion = $_SESSION['erreurConnexion'] ?? '';
unset($_SESSION['erreurConnexion']);
$ouvrirConnexion = !$estAdmin && (isset($_GET['connexion']) || $erreurConnexion !== '');

$connexion = new MaConnexion();
$gestionRepas = new GestionRepas($connexion);

$repasCarte = $gestionRepas->selectRepasCarte();

// Données des repas disponibles pour la fenêtre de détail (lues par script/JS/carte.js)
$donneesCarte = [];
foreach ($repasCarte as $unRepas) {
    if ((int) $unRepas['Disponible'] !== 1) {
        continue;
    }
    $idRepas = (int) $unRepas['ID_Repas'];

    $donneesCarte[$idRepas] = [
        'id' => $idRepas,
        'nom' => $unRepas['Nom_Repas'],
        'description' => $unRepas['Description'] ?? '',
        'prix' => (float) $unRepas['Prix'],
        'image' => $unRepas['Image'] ?? '',
        'allergenes' => array_column($gestionRepas->selectAllergenes_Repas($idRepas), 'Nom_Allergene'),
        'options' => array_column($gestionRepas->selectOptions_Repas($idRepas), 'Nom_Option'),
    ];
}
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

    <?php
    // Bandeau du mode administrateur (jamais envoyé aux clients)
    if ($estAdmin) {
        include "module/moduleBarreAdmin.php";
    }
    ?>

    <main class="pageCarte">

        <!-- Partie titre et horaires -->

        <?php echo $estAdmin ? Securite::afficherMessageAdmin() : '' ?>

        <section class="carteIntro">
            <p class="carteDate"><?php echo dateDuJour() ?></p>
            <h1 class="carteTitre">Carte du jour</h1>
            <p class="etatCommandes<?php echo Creneau::estOuvert() ? ' etatOuvert' : '' ?>"><?php echo Creneau::texteEtat() ?></p>
            <p class="carteHoraires">Commandes en ligne <?php echo Creneau::texteHoraires() ?>.</p>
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

                // boutons de gestion du gérant : chaque bouton est un petit formulaire POST avec jeton
                $actionsAdmin = '';
                if ($estAdmin) {
                    $idRepas = (int) $unRepas['ID_Repas'];
                    $actionsAdmin = '
                        <div class="actionsAdmin">
                            <a class="boutonAdmin" href="gestionRepas.php?id=' . $idRepas . '#formulaireRepas">Modifier</a>
                            <form action="php/BDD/majDisponibilite.php" method="post">
                                ' . Securite::champJeton() . '
                                <input type="hidden" name="idRepas" value="' . $idRepas . '">
                                <input type="hidden" name="disponible" value="' . ($disponible ? '0' : '1') . '">
                                <button type="submit" class="boutonAdmin">' . ($disponible ? 'Mettre indisponible' : 'Remettre disponible') . '</button>
                            </form>
                            <form action="php/BDD/majAfficheCarte.php" method="post" data-confirmer="Retirer « ' . $nom . ' » de la carte du jour ? Les clients ne le verront plus. Vous pourrez le remettre depuis « Gérer les repas ».">
                                ' . Securite::champJeton() . '
                                <input type="hidden" name="idRepas" value="' . $idRepas . '">
                                <input type="hidden" name="afficheCarte" value="0">
                                <button type="submit" class="boutonAdmin boutonAdminDanger" aria-label="Retirer ' . $nom . ' de la carte du jour">Retirer</button>
                            </form>
                        </div>';
                }

                echo '
                <article class="carteRepas' . ($disponible ? '' : ' carteRepasIndisponible') . '" id="repas-' . (int) $unRepas['ID_Repas'] . '"' . ($disponible ? ' data-id-repas="' . (int) $unRepas['ID_Repas'] . '"' : '') . '>
                    <div class="carteRepasImageContainer">
                        ' . $image . '
                        ' . ($disponible ? '' : '<span class="badgeIndisponible">Indisponible</span>') . '
                    </div>
                    <div class="carteRepasContenu">
                        <h2 class="carteRepasNom">' . $nom . '</h2>
                        <p class="carteRepasDescription">' . Securite::echapper($unRepas['Description']) . '</p>
                        <div class="carteRepasBas">
                            <p class="carteRepasPrix">' . formatPrix($unRepas['Prix']) . '</p>
                            <button type="button" class="boutonCarte boutonChoisir" data-id-repas="' . (int) $unRepas['ID_Repas'] . '"' . ($disponible ? '' : ' disabled') . '>
                                ' . ($disponible ? 'Choisir' : 'Épuisé') . '
                            </button>
                        </div>
                        ' . $actionsAdmin . '
                    </div>
                </article>';
            }
            ?>
        </section>

    </main>

    <!-- Barre du panier (visible quand le panier n'est pas vide) -->

    <a class="barrePanier" id="barrePanier" href="panier.php" hidden>
        <span>Voir le panier (<span id="barrePanierNombre">0</span>)</span>
        <span id="barrePanierTotal">0,00 €</span>
    </a>

    <p class="messageAjout" id="messageAjout" role="status" aria-live="polite"></p>

    <!-- Fenêtre de détail d'un repas (remplie par script/JS/carte.js) -->

    <dialog class="fenetreRepas" id="fenetreRepas" aria-labelledby="fenetreRepasNom">
        <form method="dialog">
            <button class="boutonFermer" aria-label="Fermer">×</button>
        </form>

        <img class="fenetreRepasImage" id="fenetreRepasImage" src="" alt="" width="800" height="600">

        <div class="fenetreRepasContenu">
            <h2 class="fenetreRepasNom" id="fenetreRepasNom"></h2>
            <p class="fenetreRepasPrix" id="fenetreRepasPrix"></p>
            <p class="fenetreRepasDescription" id="fenetreRepasDescription"></p>

            <section class="fenetreRubrique">
                <h3 class="fenetreRubriqueTitre">Allergènes</h3>
                <ul class="listeAllergenes" id="fenetreRepasAllergenes"></ul>
            </section>

            <fieldset class="fenetreRubrique" id="fenetreRepasOptions">
                <legend class="fenetreRubriqueTitre">Option</legend>
                <div class="listeOptions" id="listeOptions"></div>
            </fieldset>

            <div class="fenetreRubrique fenetreQuantite">
                <span class="fenetreRubriqueTitre" id="labelQuantite">Quantité</span>
                <div class="selecteurQuantite" role="group" aria-labelledby="labelQuantite">
                    <button type="button" class="boutonQuantite" id="boutonMoins" aria-label="Retirer un repas">−</button>
                    <output class="valeurQuantite" id="valeurQuantite">1</output>
                    <button type="button" class="boutonQuantite" id="boutonPlus" aria-label="Ajouter un repas">+</button>
                </div>
            </div>

            <button type="button" class="boutonCarte boutonLarge" id="boutonAjouterPanier">Ajouter au panier</button>
        </div>
    </dialog>

    <?php
    // Fenêtre « Espace gérant » : écrite seulement quand elle est demandée (lien ?connexion=1
    // ou mot de passe faux). La carte vue par les clients ne contient donc aucun champ
    // mot de passe : sinon les robots anti-hameçonnage (Google Safe Browsing) peuvent
    // prendre la page d'accueil pour une fausse page de connexion et la classer « Dangereux ».
    if ($ouvrirConnexion) {
        echo '
    <dialog class="fenetreConnexion" id="fenetreConnexion" aria-labelledby="titreConnexion" data-ouvrir>
        <form class="formulaireConnexion" action="php/BDD/connexionAdmin.php" method="post">
            <h2 class="formulaireTitre" id="titreConnexion">Espace gérant</h2>
            <p class="formulaireAide">Saisissez votre mot de passe pour afficher les boutons de gestion sur la carte.</p>
            ' . ($erreurConnexion !== '' ? '<p class="alerteErreur" role="alert">' . Securite::echapper($erreurConnexion) . '</p>' : '') . '
            ' . Securite::champJeton() . '
            <div class="champ">
                <label for="motDePasse">Mot de passe</label>
                <input type="password" id="motDePasse" name="motDePasse" autocomplete="current-password" required>
            </div>
            <div class="boutonsConnexion">
                <button type="submit" class="boutonCarte">Se connecter</button>
                <button type="button" class="boutonSecondaire" id="boutonAnnulerConnexion">Annuler</button>
            </div>
        </form>
    </dialog>';
    }
    ?>

    <?php include "module/moduleFooter.php" ?>

    <script id="donneesCarte" type="application/json"><?php echo json_encode($donneesCarte, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
    <script src="script/JS/panier.js"></script>
    <script src="script/JS/carte.js"></script>
    <script src="script/JS/connexionGerant.js"></script>
    <?php echo $estAdmin ? '<script src="script/JS/confirmerAction.js"></script>' : '' ?>

</body>

</html>
