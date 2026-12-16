// ============================================================
// Page panier : affiche les lignes, change les quantités, supprime, total.
// ============================================================

document.addEventListener("DOMContentLoaded", function () {
    const panierVide = document.getElementById("panierVide");
    const panierContenu = document.getElementById("panierContenu");
    const listePanier = document.getElementById("listePanier");
    const total = document.getElementById("panierTotal");

    // Fonction qui crée un bouton de la ligne
    function creerBouton(texte, classe, etiquette, action) {
        const bouton = document.createElement("button");
        bouton.type = "button";
        bouton.className = classe;
        bouton.textContent = texte;
        bouton.setAttribute("aria-label", etiquette);
        bouton.addEventListener("click", action);
        return bouton;
    }

    // Fonction qui redessine tout le panier
    function afficherPanier() {
        const panier = lirePanier();

        panierVide.hidden = panier.length > 0;
        panierContenu.hidden = panier.length === 0;
        listePanier.replaceChildren();

        panier.forEach(function (ligne, index) {
            const element = document.createElement("li");
            element.className = "lignePanier";

            // nom et option
            const infos = document.createElement("div");
            infos.className = "lignePanierInfos";
            const nom = document.createElement("p");
            nom.className = "lignePanierNom";
            nom.textContent = ligne.nom;
            infos.appendChild(nom);
            if (ligne.option) {
                const option = document.createElement("p");
                option.className = "lignePanierOption";
                option.textContent = ligne.option;
                infos.appendChild(option);
            }
            const prixUnitaire = document.createElement("p");
            prixUnitaire.className = "lignePanierOption";
            prixUnitaire.textContent = formatPrix(ligne.prix) + " l'unité";
            infos.appendChild(prixUnitaire);

            // quantité : − 2 +
            const quantite = document.createElement("div");
            quantite.className = "selecteurQuantite";
            const moins = creerBouton("−", "boutonQuantite", "Retirer un " + ligne.nom, function () {
                changerQuantite(index, ligne.quantite - 1);
                afficherPanier();
            });
            const valeur = document.createElement("output");
            valeur.className = "valeurQuantite";
            valeur.textContent = ligne.quantite;
            const plus = creerBouton("+", "boutonQuantite", "Ajouter un " + ligne.nom, function () {
                changerQuantite(index, ligne.quantite + 1);
                afficherPanier();
            });
            plus.disabled = ligne.quantite >= QUANTITE_MAX;
            quantite.append(moins, valeur, plus);

            // prix de la ligne et suppression
            const bas = document.createElement("div");
            bas.className = "lignePanierBas";
            const prixLigne = document.createElement("p");
            prixLigne.className = "lignePanierPrix";
            prixLigne.textContent = formatPrix(ligne.prix * ligne.quantite);
            const supprimer = creerBouton("Retirer", "boutonRetirer", "Retirer " + ligne.nom + " du panier", function () {
                changerQuantite(index, 0);
                afficherPanier();
            });
            bas.append(quantite, prixLigne, supprimer);

            element.append(infos, bas);
            listePanier.appendChild(element);
        });

        total.textContent = formatPrix(totalPanier(panier));
    }

    afficherPanier();

    // le panier peut changer dans un autre onglet
    window.addEventListener("storage", function (evenement) {
        if (evenement.key === CLE_PANIER) {
            afficherPanier();
        }
    });
});
