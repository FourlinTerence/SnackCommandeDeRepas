// ============================================================
// Panier : gardé dans le navigateur (localStorage), sans compte client.
// Utilisé par la carte (index.php) et par la page panier (panier.php).
// Les prix gardés ici servent à l'affichage : le serveur les recalcule
// à la validation de la commande.
// ============================================================

const CLE_PANIER = "panierSnackTiPayet";
const QUANTITE_MAX = 20;

// Si le navigateur bloque localStorage (navigation privée), le panier reste en mémoire
let panierEnMemoire = [];

// Fonction qui lit le panier : tableau de lignes { idRepas, nom, prix, option, quantite }
function lirePanier() {
    try {
        const texte = localStorage.getItem(CLE_PANIER);
        const panier = texte ? JSON.parse(texte) : [];
        return Array.isArray(panier) ? panier : [];
    } catch (erreur) {
        return panierEnMemoire;
    }
}

// Fonction qui enregistre le panier
function enregistrerPanier(panier) {
    panierEnMemoire = panier;
    try {
        localStorage.setItem(CLE_PANIER, JSON.stringify(panier));
    } catch (erreur) {
        // pas de stockage possible : le panier en mémoire suffit pour cette page
    }
}

// Fonction qui ajoute un repas ; même repas + même option = on additionne les quantités
function ajouterAuPanier(repas, option, quantite) {
    const panier = lirePanier();
    const ligne = panier.find(function (uneLigne) {
        return uneLigne.idRepas === repas.id && uneLigne.option === option;
    });

    if (ligne) {
        ligne.quantite = Math.min(QUANTITE_MAX, ligne.quantite + quantite);
    } else {
        panier.push({ idRepas: repas.id, nom: repas.nom, prix: repas.prix, option: option, quantite: quantite });
    }
    enregistrerPanier(panier);
}

// Fonction qui change la quantité d'une ligne (0 = supprimer la ligne)
function changerQuantite(index, quantite) {
    const panier = lirePanier();
    if (!panier[index]) {
        return;
    }
    if (quantite <= 0) {
        panier.splice(index, 1);
    } else {
        panier[index].quantite = Math.min(QUANTITE_MAX, quantite);
    }
    enregistrerPanier(panier);
}

function viderPanier() {
    enregistrerPanier([]);
}

function nombreDeRepas(panier) {
    return panier.reduce(function (total, ligne) { return total + ligne.quantite; }, 0);
}

function totalPanier(panier) {
    return panier.reduce(function (total, ligne) { return total + ligne.prix * ligne.quantite; }, 0);
}

// 11.5 -> « 11,50 € »
function formatPrix(prix) {
    return prix.toFixed(2).replace(".", ",") + " €";
}

// Fonction qui met à jour la barre « Voir le panier » si elle est dans la page
function majBarrePanier() {
    const barre = document.getElementById("barrePanier");
    if (!barre) {
        return;
    }
    const panier = lirePanier();
    const nombre = nombreDeRepas(panier);

    barre.hidden = nombre === 0;
    document.getElementById("barrePanierNombre").textContent = nombre;
    document.getElementById("barrePanierTotal").textContent = formatPrix(totalPanier(panier));
}

// le panier peut changer dans un autre onglet
window.addEventListener("storage", function (evenement) {
    if (evenement.key === CLE_PANIER) {
        majBarrePanier();
    }
});

document.addEventListener("DOMContentLoaded", majBarrePanier);
