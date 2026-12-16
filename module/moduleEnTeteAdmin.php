<?php
// En-tête des pages du gérant (« Gestion des repas », « Commandes du jour »), comme la maquette :
// logo + « Mode administrateur », et la navigation Repas · Commandes.
// La page qui l'inclut définit $pageAdmin : 'repas' ou 'commandes' (lien en cours).
$pageAdmin = $pageAdmin ?? '';
?>
<header class="enTete enTeteAdmin">
    <div class="enTeteAdminContenu">
        <a class="enTeteLogo" href="index.php">
            <span class="enTeteNom">Snack Ti Payet</span>
            <span class="enTeteSousTitre">Mode administrateur</span>
        </a>
        <nav class="navAdmin" aria-label="Gestion">
            <a href="gestionRepas.php" <?php echo $pageAdmin === 'repas' ? 'aria-current="page"' : '' ?>>Repas</a>
            <a href="commandesDuJour.php" <?php echo $pageAdmin === 'commandes' ? 'aria-current="page"' : '' ?>>Commandes</a>
            <form action="php/BDD/deconnexionAdmin.php" method="post">
                <?php echo Securite::champJeton() ?>
                <button type="submit" class="navAdminDeconnexion">Se déconnecter</button>
            </form>
        </nav>
    </div>
</header>
