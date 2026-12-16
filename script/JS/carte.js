// ============================================================
// carte.js — fenêtre de détail d'un repas sur la carte du jour (index.php)
//
// Fonctionnement :
//   1. index.php écrit les repas disponibles en JSON dans la balise
//      <script id="donneesCarte" type="application/json"> (allergènes et
//      options compris). Ainsi un clic n'a pas besoin de redemander au serveur.
//   2. Un clic sur la carte d'un repas (ou son bouton « Choisir ») remplit la
//      fenêtre <dialog id="fenetreRepas"> avec les infos du repas, puis l'ouvre.
//   3. Le client choisit son option et sa quantité, puis « Ajouter au panier »
//      appelle ajouterAuPanier() de panier.js.
//
// Sécurité : tout le texte venant de la base est ajouté avec textContent,
// jamais avec innerHTML. Si un nom de repas contenait du code HTML ou
// JavaScript, il serait affiché comme du texte simple, sans être exécuté.
//
// Nécessite panier.js (chargé avant) pour : ajouterAuPanier, majBarrePanier,
// formatPrix et QUANTITE_MAX.
// ============================================================

// On attend que toute la page HTML soit chargée avant de chercher les éléments
document.addEventListener("DOMContentLoaded", function () {

    // Données des repas, sous la forme { "1": { id, nom, prix, ... }, "2": {...} }
    // La clé est l'ID du repas. Les repas indisponibles n'y sont pas.
    const donneesCarte = JSON.parse(document.getElementById("donneesCarte").textContent || "{}");

    // ------------------------------------------------------------
    // Éléments de la fenêtre de détail (voir le <dialog> dans index.php)
    // ------------------------------------------------------------
    const fenetre = document.getElementById("fenetreRepas");
    const image = document.getElementById("fenetreRepasImage");
    const nom = document.getElementById("fenetreRepasNom");
    const prix = document.getElementById("fenetreRepasPrix");
    const description = document.getElementById("fenetreRepasDescription");
    const listeAllergenes = document.getElementById("fenetreRepasAllergenes");
    const rubriqueOptions = document.getElementById("fenetreRepasOptions");
    const listeOptions = document.getElementById("listeOptions");
    const valeurQuantite = document.getElementById("valeurQuantite");
    const boutonMoins = document.getElementById("boutonMoins");
    const boutonPlus = document.getElementById("boutonPlus");
    const boutonAjouter = document.getElementById("boutonAjouterPanier");
    const messageAjout = document.getElementById("messageAjout");

    // État de la fenêtre : le repas affiché et la quantité choisie
    let repasOuvert = null;
    let quantite = 1;

    // ------------------------------------------------------------
    // Fonction qui affiche la quantité et met à jour les boutons
    // ------------------------------------------------------------
    function majQuantite() {
        valeurQuantite.textContent = quantite;

        // on grise « − » à 1 et « + » au maximum, pour rester entre 1 et QUANTITE_MAX
        boutonMoins.disabled = quantite <= 1;
        boutonPlus.disabled = quantite >= QUANTITE_MAX;

        // le bouton affiche directement le prix total : « Ajouter au panier · 22,00 € »
        boutonAjouter.textContent = "Ajouter au panier · " + formatPrix(repasOuvert.prix * quantite);
    }

    // ------------------------------------------------------------
    // Fonction qui remplit puis ouvre la fenêtre pour un repas
    //   idRepas : l'ID lu dans l'attribut data-id-repas de la carte cliquée
    // ------------------------------------------------------------
    function ouvrirRepas(idRepas) {
        const repas = donneesCarte[idRepas];
        if (!repas) {
            return; // repas indisponible (absent des données) : pas de fenêtre
        }

        // chaque ouverture repart de zéro : quantité 1
        repasOuvert = repas;
        quantite = 1;

        // photo (cachée si le gérant n'en a pas mis), nom, prix et description
        image.hidden = !repas.image;
        image.src = repas.image || "";
        image.alt = repas.nom;
        nom.textContent = repas.nom;
        prix.textContent = formatPrix(repas.prix);
        description.textContent = repas.description;

        // --- Allergènes : une pastille <li> par allergène ---
        // replaceChildren() sans argument vide la liste du repas ouvert avant
        listeAllergenes.replaceChildren();
        if (repas.allergenes.length === 0) {
            const aucun = document.createElement("li");
            aucun.className = "allergeneAucun";
            aucun.textContent = "Aucun allergène déclaré";
            listeAllergenes.appendChild(aucun);
        }
        repas.allergenes.forEach(function (unAllergene) {
            const element = document.createElement("li");
            element.className = "allergene";
            element.textContent = unAllergene;
            listeAllergenes.appendChild(element);
        });

        // --- Options : un bouton radio par option, la première est cochée ---
        // Tous les radios ont le même name="option" : un seul peut être coché.
        // Si le repas n'a pas d'option, toute la rubrique est cachée.
        listeOptions.replaceChildren();
        rubriqueOptions.hidden = repas.options.length === 0;
        repas.options.forEach(function (uneOption, index) {
            // le <label> entoure le radio : cliquer sur le texte coche aussi le radio
            const label = document.createElement("label");
            label.className = "option";
            const radio = document.createElement("input");
            radio.type = "radio";
            radio.name = "option";
            radio.value = uneOption;
            radio.checked = index === 0;
            label.append(radio, " " + uneOption);
            listeOptions.appendChild(label);
        });

        majQuantite();

        // showModal() ouvre la fenêtre par-dessus la page, assombrit le fond
        // (::backdrop en CSS) et permet de la fermer avec la touche Échap
        fenetre.showModal();
    }

    // ------------------------------------------------------------
    // Événements
    // ------------------------------------------------------------

    // Clic sur une carte de repas disponible (seules elles ont data-id-repas
    // sur l'<article>). Le bouton « Choisir » est dans la carte : son clic
    // remonte jusqu'à elle, donc un seul écouteur suffit pour les deux.
    document.querySelectorAll(".carteRepas[data-id-repas]").forEach(function (carte) {
        carte.addEventListener("click", function (evenement) {
            // en mode administrateur, les boutons « Modifier », « Mettre indisponible » et « Retirer »
            // sont dans la carte : un clic dessus ne doit pas ouvrir la fenêtre du client
            if (evenement.target.closest(".actionsAdmin")) {
                return;
            }
            // dataset.idRepas lit l'attribut HTML data-id-repas
            ouvrirRepas(carte.dataset.idRepas);
        });
    });

    // Boutons − et + de la quantité
    boutonMoins.addEventListener("click", function () {
        quantite = Math.max(1, quantite - 1);
        majQuantite();
    });

    boutonPlus.addEventListener("click", function () {
        quantite = Math.min(QUANTITE_MAX, quantite + 1);
        majQuantite();
    });

    // Bouton « Ajouter au panier »
    boutonAjouter.addEventListener("click", function () {
        // option cochée, ou "" si le repas n'a pas d'option
        const optionCochee = listeOptions.querySelector("input[name=option]:checked");
        ajouterAuPanier(repasOuvert, optionCochee ? optionCochee.value : "", quantite);

        // on ferme la fenêtre et on met à jour la barre « Voir le panier »
        fenetre.close();
        majBarrePanier();

        // petit message de confirmation en haut de l'écran pendant 2,5 secondes
        // (role="status" dans le HTML : il est aussi lu par les lecteurs d'écran)
        messageAjout.textContent = quantite + " × " + repasOuvert.nom + " ajouté au panier";
        messageAjout.classList.add("messageAjoutVisible");
        setTimeout(function () {
            messageAjout.classList.remove("messageAjoutVisible");
        }, 2500);
    });

    // Clic sur le fond assombri : ferme la fenêtre.
    // Le fond fait partie du <dialog> lui-même : si la cible du clic est le
    // <dialog> (et pas un élément à l'intérieur), c'est qu'on a cliqué à côté.
    fenetre.addEventListener("click", function (evenement) {
        if (evenement.target === fenetre) {
            fenetre.close();
        }
    });

    // Le bouton × n'a pas besoin de JavaScript : il est dans un
    // <form method="dialog">, qui ferme la fenêtre tout seul.
});
