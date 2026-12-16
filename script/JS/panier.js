// ============================================================
// panier.js — fonctions du panier, partagées par deux pages :
//   - index.php  (la carte du jour)  : ajout au panier + barre « Voir le panier »
//   - panier.php (la page panier)    : affichage, quantités, suppression
//
// Pas de compte client : le panier est gardé dans le navigateur grâce à
// localStorage (une petite mémoire propre au site, qui reste même si on
// ferme l'onglet). Rien n'est envoyé au serveur avant la validation.
//
// Le panier est un tableau de « lignes ». Exemple avec 2 lignes :
//   [
//     { idRepas: 1, nom: "Cari camarons", prix: 11, option: "Sans piment", quantite: 2 },
//     { idRepas: 2, nom: "Rougail saucisse", prix: 9, option: "Avec piment", quantite: 1 }
//   ]
//
// ATTENTION : le client peut modifier ce tableau dans son navigateur.
// Les prix gardés ici servent seulement à l'affichage : le serveur
// recalculera tous les prix depuis la base à la validation de la commande.
//
// Ce fichier doit être chargé AVANT carte.js et pagePanier.js,
// qui utilisent ses fonctions et ses constantes.
// ============================================================

// Nom sous lequel le panier est rangé dans localStorage
// (visible dans les outils du navigateur : F12 > Application > Local Storage)
const CLE_PANIER = "panierSnackTiPayet";

// Nombre maximum d'un même repas par ligne (évite les commandes farfelues)
const QUANTITE_MAX = 20;

// localStorage peut être bloqué (navigation privée sur certains navigateurs,
// cookies désactivés...). Dans ce cas on garde le panier dans cette variable :
// il fonctionne sur la page en cours mais est perdu en changeant de page.
let panierEnMemoire = [];


// ------------------------------------------------------------
// Lecture et enregistrement
// ------------------------------------------------------------

// Fonction qui lit le panier et renvoie toujours un tableau (vide si pas de panier)
function lirePanier() {
    try {
        // localStorage ne garde que du texte : on retransforme le texte JSON en tableau
        const texte = localStorage.getItem(CLE_PANIER);
        const panier = texte ? JSON.parse(texte) : [];

        // si le contenu a été abîmé (pas un tableau), on repart d'un panier vide
        return Array.isArray(panier) ? panier : [];
    } catch (erreur) {
        // localStorage bloqué ou JSON illisible : on utilise le panier en mémoire
        return panierEnMemoire;
    }
}

// Fonction qui enregistre le panier (le tableau est transformé en texte JSON)
function enregistrerPanier(panier) {
    panierEnMemoire = panier;
    try {
        localStorage.setItem(CLE_PANIER, JSON.stringify(panier));
    } catch (erreur) {
        // pas de stockage possible : le panier en mémoire suffit pour cette page
    }
}


// ------------------------------------------------------------
// Modification du panier
// ------------------------------------------------------------

// Fonction qui ajoute un repas au panier
//   repas    : objet du repas venant de la carte ({ id, nom, prix, ... })
//   option   : texte de l'option choisie ("Sans piment") ou "" si le repas n'en a pas
//   quantite : nombre choisi dans la fenêtre (1 à QUANTITE_MAX)
// Même repas + même option = on additionne les quantités sur la même ligne.
// Même repas + option différente = nouvelle ligne (le cuisinier doit les distinguer).
function ajouterAuPanier(repas, option, quantite) {
    const panier = lirePanier();

    // on cherche une ligne déjà présente pour ce repas avec cette option
    const ligne = panier.find(function (uneLigne) {
        return uneLigne.idRepas === repas.id && uneLigne.option === option;
    });

    if (ligne) {
        // ligne trouvée : on ajoute la quantité, sans dépasser le maximum
        ligne.quantite = Math.min(QUANTITE_MAX, ligne.quantite + quantite);
    } else {
        // nouvelle ligne : on garde le nom et le prix pour pouvoir afficher
        // la page panier sans redemander les repas au serveur
        panier.push({ idRepas: repas.id, nom: repas.nom, prix: repas.prix, option: option, quantite: quantite });
    }
    enregistrerPanier(panier);
}

// Fonction qui change la quantité d'une ligne
//   index    : position de la ligne dans le tableau (0 = première ligne)
//   quantite : nouvelle quantité ; 0 ou moins = la ligne est supprimée
function changerQuantite(index, quantite) {
    const panier = lirePanier();

    // la ligne n'existe plus (ex. supprimée dans un autre onglet) : on ne fait rien
    if (!panier[index]) {
        return;
    }

    if (quantite <= 0) {
        // splice(index, 1) retire 1 élément à la position index
        panier.splice(index, 1);
    } else {
        panier[index].quantite = Math.min(QUANTITE_MAX, quantite);
    }
    enregistrerPanier(panier);
}

// Fonction qui vide entièrement le panier (servira après la validation de la commande)
function viderPanier() {
    enregistrerPanier([]);
}


// ------------------------------------------------------------
// Calculs et affichage
// ------------------------------------------------------------

// Fonction qui compte le nombre total de repas (2 caris + 1 rougail = 3)
// reduce parcourt les lignes en additionnant au fur et à mesure, en partant de 0
function nombreDeRepas(panier) {
    return panier.reduce(function (total, ligne) { return total + ligne.quantite; }, 0);
}

// Fonction qui calcule le total à payer (prix × quantité de chaque ligne)
function totalPanier(panier) {
    return panier.reduce(function (total, ligne) { return total + ligne.prix * ligne.quantite; }, 0);
}

// Fonction qui met un prix au format français : 11.5 -> « 11,50 € »
// toFixed(2) garde 2 chiffres après la virgule, puis on remplace le point par une virgule
function formatPrix(prix) {
    return prix.toFixed(2).replace(".", ",") + " €";
}

// Fonction qui met à jour la barre verte « Voir le panier (n) · total »
// La barre n'existe que sur index.php : sur les autres pages on ne fait rien.
function majBarrePanier() {
    const barre = document.getElementById("barrePanier");
    if (!barre) {
        return;
    }
    const panier = lirePanier();
    const nombre = nombreDeRepas(panier);

    // panier vide : la barre est cachée (attribut hidden)
    barre.hidden = nombre === 0;
    document.getElementById("barrePanierNombre").textContent = nombre;
    document.getElementById("barrePanierTotal").textContent = formatPrix(totalPanier(panier));
}


// ------------------------------------------------------------
// Événements
// ------------------------------------------------------------

// Si le client a le site ouvert dans deux onglets et modifie le panier dans l'un,
// le navigateur prévient les autres onglets avec l'événement « storage » :
// on met alors la barre à jour pour qu'elle reste juste.
window.addEventListener("storage", function (evenement) {
    if (evenement.key === CLE_PANIER) {
        majBarrePanier();
    }
});

// Au chargement de la page : on affiche la barre si le panier contient déjà
// des repas (ex. le client revient sur la carte depuis la page panier)
document.addEventListener("DOMContentLoaded", majBarrePanier);
