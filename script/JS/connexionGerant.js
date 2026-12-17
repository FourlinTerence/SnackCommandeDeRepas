// ============================================================
// connexionGerant.js — fenêtre « Espace gérant » sur la carte (index.php)
//
// Le lien « Espace gérant » en bas de page mène à index.php?connexion=1.
// PHP n'écrit la fenêtre (et son champ mot de passe) QUE dans ce cas, ou après
// un mot de passe faux : la carte vue par les clients ne contient aucun champ
// mot de passe (sinon Google Safe Browsing peut classer le site « Dangereux »).
//   - Sur la carte normale, il n'y a pas de fenêtre : le lien recharge la carte
//     avec ?connexion=1.
//   - La fenêtre écrite par PHP porte data-ouvrir : ce script l'ouvre au chargement.
//
// La vérification du mot de passe se fait uniquement côté serveur
// (php/BDD/connexionAdmin.php). Ce script ne gère que l'affichage.
// ============================================================

document.addEventListener("DOMContentLoaded", function () {
    const fenetre = document.getElementById("fenetreConnexion");
    if (!fenetre) {
        return; // fenêtre non demandée, ou gérant déjà connecté
    }

    const champMotDePasse = document.getElementById("motDePasse");

    // Fonction qui ouvre la fenêtre et place le curseur dans le champ mot de passe
    function ouvrirConnexion() {
        fenetre.showModal();
        champMotDePasse.focus();
    }

    // fenêtre fermée puis lien du pied de page touché à nouveau : on la rouvre sans recharger
    const lien = document.getElementById("lienGerant");
    if (lien) {
        lien.addEventListener("click", function (evenement) {
            evenement.preventDefault();
            ouvrirConnexion();
        });
    }

    // bouton « Annuler »
    document.getElementById("boutonAnnulerConnexion").addEventListener("click", function () {
        fenetre.close();
    });

    // fenêtre demandée par PHP (lien « Espace gérant », ou mot de passe faux)
    if (fenetre.hasAttribute("data-ouvrir")) {
        ouvrirConnexion();
        // on retire ?connexion=1 de l'adresse : un rechargement ne rouvrira pas la fenêtre
        history.replaceState(null, "", "index.php");
    }
});
