<?php
// Bandeau du mode administrateur, affiché en haut de la carte et des pages du gérant.
// La page qui l'inclut doit :
//   - avoir vérifié que la session est administrateur (jamais affiché aux clients) ;
//   - avoir créé $connexion (MaConnexion) ;
//   - définir $pageAdmin : 'carte', 'repas', 'formulaire' ou 'commandes' (bouton en cours).
require_once __DIR__ . '/../php/BDD/GestionCommandes.php';

$compteurCommandes = (new GestionCommandes($connexion))->compterCommandesDuJour();
$pageAdmin = $pageAdmin ?? '';

// Fonction qui écrit un lien de la barre ; aria-current indique la page en cours
function lienBarreAdmin($href, $texte, $page, $pageAdmin, $classe = 'boutonAdmin')
{
    return '<a class="' . $classe . '" href="' . $href . '"' . ($page === $pageAdmin ? ' aria-current="page"' : '') . '>' . $texte . '</a>';
}

echo '
    <section class="barreAdmin" aria-label="Mode administrateur">
        <div class="barreAdminContenu">
            <p class="barreAdminStatut">
                <strong>Mode administrateur</strong>
                <span>Connecté : M. Payet</span>
            </p>
            <nav class="barreAdminLiens" aria-label="Gestion">
                ' . lienBarreAdmin('index.php', 'Carte', 'carte', $pageAdmin) . '
                ' . lienBarreAdmin('commandesDuJour.php', 'Commandes du jour (<span id="compteurCommandes">' . $compteurCommandes['nombre'] . '</span>)', 'commandes', $pageAdmin) . '
                ' . lienBarreAdmin('formulaireRepas.php', '+ Ajouter un plat', 'formulaire', $pageAdmin, 'boutonAdmin boutonAdminPrincipal') . '
                ' . lienBarreAdmin('gestionRepas.php', 'Gérer les repas', 'repas', $pageAdmin) . '
                <form action="php/BDD/deconnexionAdmin.php" method="post">
                    ' . Securite::champJeton() . '
                    <button type="submit" class="boutonAdmin">Se déconnecter</button>
                </form>
            </nav>
        </div>
    </section>';
