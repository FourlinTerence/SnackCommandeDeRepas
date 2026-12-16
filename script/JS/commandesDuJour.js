// ============================================================
// commandesDuJour.js — mise à jour automatique et alerte sonore (CA-13)
//
// Chaque minute, le script demande au serveur le plus grand numéro de
// commande du jour (php/BDD/nombreCommandes.php, réponse JSON légère).
// S'il est plus grand que celui affiché, une nouvelle commande est arrivée :
//   1. on recharge la liste des commandes sans recharger toute la page
//      (le son reste ainsi activé) ;
//   2. on met à jour le compteur « Commandes du jour (n) » de la barre ;
//   3. on joue un petit « ding-dong » si le gérant a activé le son ;
//   4. on surligne les nouvelles commandes.
//
// Le son : les navigateurs interdisent de jouer un son tant que la personne
// n'a pas touché la page. Le bouton « Activer le son » sert à ça ; son choix
// est retenu sur le téléphone (localStorage).
// ============================================================

document.addEventListener("DOMContentLoaded", function () {
    const page = document.getElementById("pageCommandes");
    const boutonSon = document.getElementById("boutonSon");
    const INTERVALLE = 60 * 1000; // une minute
    const CLE_SON = "sonCommandesSnackTiPayet";

    // AudioContext : l'outil du navigateur pour fabriquer des sons sans fichier audio
    let contexteAudio = null;
    let sonActive = localStorage.getItem(CLE_SON) === "oui";


    // ------------------------------------------------------------
    // Son
    // ------------------------------------------------------------

    // Fonction qui affiche l'état du bouton (aria-pressed : bouton « enfoncé » ou non)
    function majBoutonSon() {
        boutonSon.textContent = sonActive ? "🔔 Son activé" : "🔕 Activer le son";
        boutonSon.setAttribute("aria-pressed", sonActive ? "true" : "false");
    }

    // Fonction qui prépare (ou réveille) le son ; doit être appelée après un clic
    function preparerSon() {
        if (!contexteAudio) {
            contexteAudio = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (contexteAudio.state === "suspended") {
            contexteAudio.resume();
        }
    }

    // Fonction qui joue une note : fréquence en Hz, début et durée en secondes
    function note(frequence, debut, duree) {
        const oscillateur = contexteAudio.createOscillator();
        const volume = contexteAudio.createGain();
        oscillateur.type = "sine";
        oscillateur.frequency.value = frequence;
        // le volume baisse doucement jusqu'à 0 pour éviter un « clic » à la fin
        volume.gain.setValueAtTime(0.4, contexteAudio.currentTime + debut);
        volume.gain.exponentialRampToValueAtTime(0.001, contexteAudio.currentTime + debut + duree);
        oscillateur.connect(volume).connect(contexteAudio.destination);
        oscillateur.start(contexteAudio.currentTime + debut);
        oscillateur.stop(contexteAudio.currentTime + debut + duree);
    }

    // « ding-dong » joué deux fois
    function jouerAlerte() {
        if (!sonActive || !contexteAudio) {
            return;
        }
        [0, 1.2].forEach(function (decalage) {
            note(880, decalage, 0.5);       // ding (la aigu)
            note(660, decalage + 0.45, 0.7); // dong (mi)
        });
    }

    boutonSon.addEventListener("click", function () {
        sonActive = !sonActive;
        localStorage.setItem(CLE_SON, sonActive ? "oui" : "non");
        majBoutonSon();
        if (sonActive) {
            preparerSon();
            jouerAlerte(); // petit essai pour régler le volume du téléphone
        }
    });

    // son déjà activé lors d'une visite précédente : il se réveille au premier toucher de la page
    document.addEventListener("pointerdown", function () {
        if (sonActive) {
            preparerSon();
        }
    }, { once: true });

    majBoutonSon();


    // ------------------------------------------------------------
    // Vérification des nouvelles commandes
    // ------------------------------------------------------------

    // Fonction qui recharge la liste : on télécharge la page, on en extrait le <main>
    // et on remplace le contenu actuel (les formulaires gardent leur jeton CSRF)
    async function rechargerListe(ancienDernierId) {
        const reponse = await fetch("commandesDuJour.php", { cache: "no-store" });
        const html = await reponse.text();
        // DOMParser transforme le texte HTML en document, sans l'afficher
        const nouvellePage = new DOMParser().parseFromString(html, "text/html");
        const nouveauMain = nouvellePage.getElementById("pageCommandes");
        if (!nouveauMain) {
            return; // session expirée : la page renvoyée n'est pas la bonne
        }

        // on garde le bouton du son actuel (son état et ses écouteurs)
        nouveauMain.querySelector("#boutonSon").replaceWith(boutonSon);
        page.replaceChildren(...nouveauMain.childNodes);
        page.dataset.dernierId = nouveauMain.dataset.dernierId;

        // surlignage des commandes plus récentes que l'ancien dernier numéro
        page.querySelectorAll(".commande").forEach(function (commande) {
            if (Number(commande.id.replace("commande-", "")) > ancienDernierId) {
                commande.classList.add("commandeNouvelle");
            }
        });
        document.getElementById("alerteNouvelle").hidden = false;
    }

    async function verifierNouvellesCommandes() {
        try {
            const reponse = await fetch("php/BDD/nombreCommandes.php", { cache: "no-store" });
            if (!reponse.ok) {
                return; // déconnecté (403) ou serveur indisponible : on réessaiera
            }
            const donnees = await reponse.json();
            const dernierIdAffiche = Number(page.dataset.dernierId);

            // nombre de commandes reçues (sous le titre), toujours à jour
            document.getElementById("compteurCommandes").textContent = donnees.nombre;

            if (donnees.dernierId > dernierIdAffiche) {
                await rechargerListe(dernierIdAffiche);
                jouerAlerte();
                // le titre de l'onglet clignote aussi un peu : « (!) Commandes du jour »
                document.title = "(!) Snack Ti Payet · Commandes du jour";
            }
        } catch (erreur) {
            // pas de réseau : on réessaiera à la prochaine vérification
        }
    }

    setInterval(verifierNouvellesCommandes, INTERVALLE);

    // quand le gérant revient sur l'onglet (écran rallumé...), on vérifie tout de suite
    document.addEventListener("visibilitychange", function () {
        if (document.visibilityState === "visible") {
            verifierNouvellesCommandes();
            document.title = "Snack Ti Payet · Commandes du jour";
        }
    });
});
