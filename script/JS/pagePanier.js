// ============================================================
// pagePanier.js — affichage de la page panier (panier.php)
//
// panier.php ne contient que des conteneurs vides : c'est ce script qui
// lit le panier (localStorage, via panier.js) et construit une ligne HTML
// par repas, avec les boutons − / + et « Retirer ».
//
// Principe : à chaque modification, on change le panier puis on redessine
// toute la liste avec afficherPanier(). C'est simple et toujours juste
// (quelques lignes à redessiner, c'est instantané).
//
// Sécurité : comme dans carte.js, les textes sont mis avec textContent,
// jamais avec innerHTML (le panier peut être modifié par le client).
//
// Nécessite panier.js (chargé avant) pour : lirePanier, changerQuantite,
// totalPanier, formatPrix, QUANTITE_MAX et CLE_PANIER.
// ============================================================

// On attend que toute la page HTML soit chargée avant de chercher les éléments
document.addEventListener("DOMContentLoaded", function () {

    // Les deux blocs de panier.php : un seul est visible à la fois
    const panierVide = document.getElementById("panierVide");       // « Votre panier est vide »
    const panierContenu = document.getElementById("panierContenu"); // la liste + le total
    const listePanier = document.getElementById("listePanier");     // le <ul> à remplir
    const total = document.getElementById("panierTotal");

    // ------------------------------------------------------------
    // Fonction qui crée un bouton (utilisée pour −, + et « Retirer »)
    //   texte     : ce qui est écrit sur le bouton
    //   classe    : classe CSS
    //   etiquette : texte lu par les lecteurs d'écran (aria-label), plus
    //               précis que « − » tout seul : « Retirer un Cari camarons »
    //   action    : fonction appelée au clic
    // ------------------------------------------------------------
    function creerBouton(texte, classe, etiquette, action) {
        const bouton = document.createElement("button");
        bouton.type = "button";
        bouton.className = classe;
        bouton.textContent = texte;
        bouton.setAttribute("aria-label", etiquette);
        bouton.addEventListener("click", action);
        return bouton;
    }

    // ------------------------------------------------------------
    // Fonction qui redessine tout le panier
    // Chaque ligne du panier donne ce HTML :
    //   <li class="lignePanier">
    //     <div class="lignePanierInfos">  nom, option, prix à l'unité  </div>
    //     <div class="lignePanierBas">
    //       [− 2 +]   22,00 €   [Retirer]
    //     </div>
    //   </li>
    // ------------------------------------------------------------
    function afficherPanier() {
        const panier = lirePanier();

        // panier vide : on montre le message ; sinon la liste et le total
        panierVide.hidden = panier.length > 0;
        panierContenu.hidden = panier.length === 0;

        // on vide la liste avant de la reconstruire
        listePanier.replaceChildren();

        // index = position de la ligne dans le panier, utilisée par changerQuantite()
        panier.forEach(function (ligne, index) {
            const element = document.createElement("li");
            element.className = "lignePanier";

            // --- Partie haute : nom, option (si il y en a une) et prix unitaire ---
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

            // --- Sélecteur de quantité : − 2 + ---
            // À chaque clic : on change le panier, puis on redessine tout.
            // « − » sur une quantité de 1 donne 0 : la ligne est supprimée.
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
            // « + » grisé quand on a atteint le maximum (20)
            plus.disabled = ligne.quantite >= QUANTITE_MAX;
            quantite.append(moins, valeur, plus);

            // --- Partie basse : quantité, prix de la ligne, bouton « Retirer » ---
            const bas = document.createElement("div");
            bas.className = "lignePanierBas";
            const prixLigne = document.createElement("p");
            prixLigne.className = "lignePanierPrix";
            prixLigne.textContent = formatPrix(ligne.prix * ligne.quantite);
            // « Retirer » met la quantité à 0, ce qui supprime la ligne
            const supprimer = creerBouton("Retirer", "boutonRetirer", "Retirer " + ligne.nom + " du panier", function () {
                changerQuantite(index, 0);
                afficherPanier();
            });
            bas.append(quantite, prixLigne, supprimer);

            // on assemble la ligne et on l'ajoute à la liste
            element.append(infos, bas);
            listePanier.appendChild(element);
        });

        // total de tout le panier (affichage seulement : recalculé par le serveur)
        total.textContent = formatPrix(totalPanier(panier));
    }

    // Premier affichage à l'ouverture de la page
    afficherPanier();

    // Si le panier change dans un autre onglet (ajout depuis la carte ouverte
    // à côté), le navigateur envoie l'événement « storage » : on redessine.
    window.addEventListener("storage", function (evenement) {
        if (evenement.key === CLE_PANIER) {
            afficherPanier();
        }
    });
});
