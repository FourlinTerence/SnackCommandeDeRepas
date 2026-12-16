// ============================================================
// gestionRepas.js — formulaire « Créer / Modifier un repas » (gestionRepas.php)
//
// Deux rôles :
//
// 1. ALLERGÈNES : le gérant choisit un allergène dans la liste déroulante
//    (triée de A à Z) puis appuie sur « + » : une étiquette « Poisson × »
//    apparaît. Chaque étiquette contient un champ caché allergenes[] qui
//    part avec le formulaire. La croix retire l'étiquette. Un allergène déjà
//    choisi est grisé dans la liste pour éviter les doublons.
//
// 2. PHOTO : une photo prise au téléphone pèse souvent 3 à 6 Mo. Avant
//    l'envoi, elle est réduite dans le navigateur (1000 pixels de large au
//    maximum, format WebP, ou JPG si le navigateur ne sait pas faire du WebP).
//    Résultat : environ 50 à 150 Ko. Si la réduction échoue, la photo
//    d'origine part telle quelle (5 Mo maximum, revérifiée par le serveur).
// ============================================================

document.addEventListener("DOMContentLoaded", function () {

    // ------------------------------------------------------------
    // 1. Allergènes
    // ------------------------------------------------------------
    const choix = document.getElementById("choixAllergene");
    const boutonAjouter = document.getElementById("boutonAjouterAllergene");
    const etiquettes = document.getElementById("allergenesChoisis");

    // Fonction qui crée une étiquette (même HTML que etiquetteAllergene() en PHP)
    function creerEtiquette(id, nom) {
        const element = document.createElement("li");
        element.className = "etiquetteAllergene";

        const champ = document.createElement("input");
        champ.type = "hidden";
        champ.name = "allergenes[]";
        champ.value = id;

        const croix = document.createElement("button");
        croix.type = "button";
        croix.className = "boutonRetirerEtiquette";
        croix.textContent = "×";
        croix.setAttribute("aria-label", "Retirer " + nom);

        element.append(champ, nom + " ", croix);
        return element;
    }

    // Fonction qui range les étiquettes dans l'ordre alphabétique (comme la liste déroulante)
    function trierEtiquettes() {
        const liste = Array.from(etiquettes.children);
        liste.sort(function (a, b) {
            // localeCompare avec "fr" : « Œufs » se range bien entre « Moutarde » et « Poissons »
            return a.textContent.localeCompare(b.textContent, "fr", { sensitivity: "base" });
        });
        etiquettes.append(...liste);
    }

    boutonAjouter.addEventListener("click", function () {
        const option = choix.options[choix.selectedIndex];
        if (!option || option.value === "" || option.disabled) {
            choix.focus(); // rien de choisi : on ramène le gérant sur la liste
            return;
        }
        etiquettes.appendChild(creerEtiquette(option.value, option.textContent));
        trierEtiquettes();

        // l'allergène ne peut plus être choisi une deuxième fois
        option.disabled = true;
        choix.value = "";
    });

    // Clic sur une croix : on retire l'étiquette et on rend l'allergène de nouveau choisissable.
    // Un seul écouteur sur la liste (« délégation ») pour toutes les croix, même celles ajoutées après.
    etiquettes.addEventListener("click", function (evenement) {
        const croix = evenement.target.closest(".boutonRetirerEtiquette");
        if (!croix) {
            return;
        }
        const etiquette = croix.closest(".etiquetteAllergene");
        const id = etiquette.querySelector("input").value;
        const option = choix.querySelector('option[value="' + CSS.escape(id) + '"]');
        if (option) {
            option.disabled = false;
        }
        etiquette.remove();
    });


    // ------------------------------------------------------------
    // 2. Photo
    // ------------------------------------------------------------
    const champPhoto = document.getElementById("photo");
    const apercu = document.getElementById("apercuPhoto");
    const info = document.getElementById("infoPhoto");
    const formulaire = document.getElementById("formulaireRepasChamps");
    const boutonEnregistrer = document.getElementById("boutonEnregistrer");

    const LARGEUR_MAX = 1000;
    const QUALITE = 0.8;

    // vrai pendant la réduction : on empêche d'envoyer le formulaire avant la fin
    let reductionEnCours = false;

    // Fonction qui transforme un nombre d'octets en texte : 2 345 678 -> « 2,2 Mo »
    function taille(octets) {
        return octets > 1024 * 1024
            ? (octets / 1024 / 1024).toFixed(1).replace(".", ",") + " Mo"
            : Math.round(octets / 1024) + " Ko";
    }

    // Fonction qui dessine l'image en plus petit dans un <canvas> invisible,
    // puis la récupère sous forme de fichier (Blob) au format demandé
    function reduireImage(image, format) {
        const echelle = Math.min(1, LARGEUR_MAX / image.naturalWidth);
        const canvas = document.createElement("canvas");
        canvas.width = Math.round(image.naturalWidth * echelle);
        canvas.height = Math.round(image.naturalHeight * echelle);
        canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);

        // toBlob est asynchrone : on l'enveloppe dans une Promise pour pouvoir attendre le résultat
        return new Promise(function (resoudre) {
            canvas.toBlob(resoudre, format, QUALITE);
        });
    }

    champPhoto.addEventListener("change", async function () {
        const fichier = champPhoto.files[0];
        if (!fichier) {
            return;
        }

        // aperçu immédiat (URL.createObjectURL : adresse temporaire vers le fichier, sans l'envoyer)
        apercu.src = URL.createObjectURL(fichier);
        apercu.hidden = false;

        reductionEnCours = true;
        boutonEnregistrer.disabled = true;
        info.textContent = "Réduction de la photo…";

        try {
            await apercu.decode(); // on attend que l'image soit chargée pour connaître sa taille

            // WebP d'abord ; certains navigateurs renvoient du PNG s'ils ne savent pas : on passe alors en JPG
            let petiteImage = await reduireImage(apercu, "image/webp");
            if (!petiteImage || petiteImage.type !== "image/webp") {
                petiteImage = await reduireImage(apercu, "image/jpeg");
            }

            // on ne remplace que si la version réduite est vraiment plus légère
            if (petiteImage && petiteImage.size < fichier.size) {
                const extension = petiteImage.type === "image/webp" ? ".webp" : ".jpg";
                const nouveauFichier = new File([petiteImage], "photo" + extension, { type: petiteImage.type });

                // DataTransfer permet de remplacer le fichier du champ <input type="file">
                const transfert = new DataTransfer();
                transfert.items.add(nouveauFichier);
                champPhoto.files = transfert.files;

                info.textContent = "Photo prête : " + taille(fichier.size) + " → " + taille(nouveauFichier.size);
            } else {
                info.textContent = "Photo prête (" + taille(fichier.size) + ")";
            }
        } catch (erreur) {
            info.textContent = "Photo prête (" + taille(fichier.size) + ", 5 Mo maximum)";
        }

        reductionEnCours = false;
        boutonEnregistrer.disabled = false;
    });

    // un seul envoi, et jamais pendant la réduction de la photo
    formulaire.addEventListener("submit", function (evenement) {
        if (reductionEnCours) {
            evenement.preventDefault();
            return;
        }
        boutonEnregistrer.disabled = true;
        boutonEnregistrer.textContent = "Enregistrement…";
    });
});
