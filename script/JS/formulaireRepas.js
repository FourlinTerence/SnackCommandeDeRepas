// ============================================================
// formulaireRepas.js — photo d'un plat (formulaireRepas.php)
//
// Une photo prise au téléphone pèse souvent 3 à 6 Mo. Avant l'envoi, ce
// script la réduit dans le navigateur :
//   - 1000 pixels de large au maximum ;
//   - format WebP (qualité 80 %), ou JPG si le navigateur ne sait pas faire du WebP.
// Résultat : environ 50 à 150 Ko, la carte se charge vite même en 4G.
// Le fichier réduit remplace celui choisi dans le champ <input type="file">.
//
// Si le navigateur ne sait pas réduire (très vieux navigateur), la photo
// d'origine est envoyée telle quelle : le serveur accepte jusqu'à 5 Mo et
// revérifie de toute façon le fichier (php/BDD/enregistrementRepas.php).
// ============================================================

document.addEventListener("DOMContentLoaded", function () {
    const champPhoto = document.getElementById("photo");
    const apercu = document.getElementById("apercuPhoto");
    const info = document.getElementById("infoPhoto");
    const formulaire = document.getElementById("formulaireRepas");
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

        // aperçu immédiat de la photo choisie
        // (URL.createObjectURL crée une adresse temporaire vers le fichier, sans l'envoyer)
        apercu.src = URL.createObjectURL(fichier);
        apercu.hidden = false;

        reductionEnCours = true;
        boutonEnregistrer.disabled = true;
        info.textContent = "Réduction de la photo…";

        try {
            // on attend que l'image soit chargée pour connaître sa taille
            await apercu.decode();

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
            // réduction impossible : la photo d'origine sera envoyée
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
