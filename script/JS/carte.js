// ============================================================
// Carte du jour : fenêtre de détail d'un repas (<dialog>)
// Les données viennent du JSON écrit par index.php (#donneesCarte).
// Tout le texte est ajouté avec textContent : jamais de HTML venant de la base.
// ============================================================

document.addEventListener("DOMContentLoaded", function () {
    const donneesCarte = JSON.parse(document.getElementById("donneesCarte").textContent || "{}");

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

    let repasOuvert = null;
    let quantite = 1;

    // Fonction qui affiche la quantité et le prix total sur le bouton
    function majQuantite() {
        valeurQuantite.textContent = quantite;
        boutonMoins.disabled = quantite <= 1;
        boutonPlus.disabled = quantite >= QUANTITE_MAX;
        boutonAjouter.textContent = "Ajouter au panier · " + formatPrix(repasOuvert.prix * quantite);
    }

    // Fonction qui remplit puis ouvre la fenêtre pour un repas
    function ouvrirRepas(idRepas) {
        const repas = donneesCarte[idRepas];
        if (!repas) {
            return; // repas indisponible : pas de fenêtre
        }
        repasOuvert = repas;
        quantite = 1;

        image.hidden = !repas.image;
        image.src = repas.image || "";
        image.alt = repas.nom;
        nom.textContent = repas.nom;
        prix.textContent = formatPrix(repas.prix);
        description.textContent = repas.description;

        // allergènes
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

        // options : boutons radio, la première est cochée
        listeOptions.replaceChildren();
        rubriqueOptions.hidden = repas.options.length === 0;
        repas.options.forEach(function (uneOption, index) {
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
        fenetre.showModal();
    }

    // clic sur « Choisir » ou sur la carte d'un repas disponible
    document.querySelectorAll(".carteRepas[data-id-repas]").forEach(function (carte) {
        carte.addEventListener("click", function () {
            ouvrirRepas(carte.dataset.idRepas);
        });
    });

    boutonMoins.addEventListener("click", function () {
        quantite = Math.max(1, quantite - 1);
        majQuantite();
    });

    boutonPlus.addEventListener("click", function () {
        quantite = Math.min(QUANTITE_MAX, quantite + 1);
        majQuantite();
    });

    boutonAjouter.addEventListener("click", function () {
        const optionCochee = listeOptions.querySelector("input[name=option]:checked");
        ajouterAuPanier(repasOuvert, optionCochee ? optionCochee.value : "", quantite);
        fenetre.close();
        majBarrePanier();

        messageAjout.textContent = quantite + " × " + repasOuvert.nom + " ajouté au panier";
        messageAjout.classList.add("messageAjoutVisible");
        setTimeout(function () {
            messageAjout.classList.remove("messageAjoutVisible");
        }, 2500);
    });

    // clic sur le fond assombri : ferme la fenêtre
    fenetre.addEventListener("click", function (evenement) {
        if (evenement.target === fenetre) {
            fenetre.close();
        }
    });
});
