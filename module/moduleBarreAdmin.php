<?php
// Bandeau du mode administrateur sur la carte du jour (index.php), comme la maquette
// « Client · Mobile · Mode admin » : Commandes du jour (n), + Ajouter un plat,
// Gérer les repas, Se déconnecter.
// La page qui l'inclut doit avoir vérifié la session administrateur et créé $connexion.
require_once __DIR__ . '/../php/BDD/GestionCommandes.php';

$compteurCommandes = (new GestionCommandes($connexion))->compterCommandesDuJour();

echo '
    <section class="barreAdmin" aria-label="Mode administrateur">
        <div class="barreAdminContenu">
            <p class="barreAdminStatut">
                <strong>Mode administrateur</strong>
                <span>Connecté : M. Payet</span>
            </p>
            <nav class="barreAdminLiens" aria-label="Gestion">
                <a class="boutonAdmin" href="commandesDuJour.php">Commandes du jour (' . $compteurCommandes['nombre'] . ')</a>
                <a class="boutonAdmin boutonAdminPrincipal" href="gestionRepas.php#formulaireRepas">+ Ajouter un plat</a>
                <a class="boutonAdmin" href="gestionRepas.php">Gérer les repas</a>
                <form action="php/BDD/deconnexionAdmin.php" method="post">
                    ' . Securite::champJeton() . '
                    <button type="submit" class="boutonAdmin">Se déconnecter</button>
                </form>
            </nav>
        </div>
    </section>';
