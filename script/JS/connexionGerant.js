// ============================================================
// connexionGerant.js — fenêtre « Espace gérant » sur la carte (index.php)
//
// Le lien « Espace gérant » en bas de page mène à index.php?connexion=1.
//   - Sur la carte, ce script intercepte le clic et ouvre directement la
//     fenêtre, sans recharger la page.
//   - Depuis une autre page (panier...), le lien charge la carte, et PHP
//     ajoute data-ouvrir sur la fenêtre : ce script l'ouvre au chargement.
//     C'est aussi le cas après un mot de passe faux (message d'erreur affiché).
//
// La vérification du mot de passe se fait uniquement côté serveur
// (php/BDD/connexionAdmin.php). Ce script ne gère que l'affichage.
// Quand le gérant est connecté, PHP n'écrit pas la fenêtre : on ne fait rien.
// ============================================================

document.addEventListener("DOMContentLoaded", function () {
    const fenetre = document.getElementById("fenetreConnexion");
    if (!fenetre) {
        return; // gérant déjà connecté
    }

    const champMotDePasse = document.getElementById("motDePasse");

    // Fonction qui ouvre la fenêtre et place le curseur dans le champ mot de passe
    function ouvrirConnexion() {
        fenetre.showModal();
        champMotDePasse.focus();
    }

    // clic sur le lien discret du pied de page
    const lien = document.getElementById("lienGerant");
    if (lien) {
        lien.addEventListener("click", function (evenement) {
            evenement.preventDefault(); // on reste sur la page, pas de rechargement
            ouvrirConnexion();
        });
    }

    // bouton « Annuler »
    document.getElementById("boutonAnnulerConnexion").addEventListener("click", function () {
        fenetre.close();
    });

    // fenêtre demandée par PHP (lien depuis une autre page, ou mot de passe faux)
    if (fenetre.hasAttribute("data-ouvrir")) {
        ouvrirConnexion();
        // on retire ?connexion=1 de l'adresse : un rechargement ne rouvrira pas la fenêtre
        history.replaceState(null, "", "index.php");
    }
});
