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


    // ------------------------------------------------------------
    // Formulaire de commande (présent seulement quand les commandes sont ouvertes)
    //
    // Avant l'envoi :
    //   1. on vérifie les champs dans le navigateur, pour afficher les erreurs
    //      tout de suite (CA-07). Le serveur refait les MÊMES contrôles dans
    //      php/BDD/insertionCommande.php : ceux du navigateur peuvent être contournés.
    //   2. on copie le panier (localStorage) dans le champ caché « panier »,
    //      car le serveur ne peut pas lire le localStorage du client.
    //   3. on désactive le bouton pour éviter une commande envoyée deux fois.
    // ------------------------------------------------------------
    const formulaire = document.getElementById("formulaireCommande");

    if (formulaire) {
        // mêmes règles que le serveur : lettres, espaces, apostrophes, tirets
        const formatNom = /^\p{L}[\p{L}\s'’-]*$/u;
        // 10 chiffres commençant par 0, ou +262 / +33 suivi de 9 chiffres
        const formatTelephone = /^(0|\+262|\+33)[1-9][0-9]{8}$/;

        // Fonction qui affiche (ou enlève si message est vide) l'erreur sous un champ
        function afficherErreur(champ, message) {
            let erreur = document.getElementById("erreur-" + champ.id);

            if (!message) {
                if (erreur) {
                    erreur.remove();
                }
                champ.removeAttribute("aria-invalid");
                champ.removeAttribute("aria-describedby");
                return;
            }

            if (!erreur) {
                erreur = document.createElement("p");
                erreur.className = "champErreur";
                erreur.id = "erreur-" + champ.id;
                champ.after(erreur);
            }
            erreur.textContent = message;
            // aria-invalid + aria-describedby : le lecteur d'écran annonce l'erreur du champ
            champ.setAttribute("aria-invalid", "true");
            champ.setAttribute("aria-describedby", erreur.id);
        }

        // Fonction qui contrôle un champ et renvoie le message d'erreur ("" si correct)
        function verifierChamp(champ) {
            const valeur = champ.value.trim();

            if (champ.id === "telephone") {
                if (valeur === "") {
                    return "Indiquez votre numéro de téléphone.";
                }
                // on enlève espaces, points et tirets : « 0692 12 34 56 » est accepté
                return formatTelephone.test(valeur.replace(/[\s.\-]/g, "")) ? "" : "Numéro invalide. Exemple : 0692 12 34 56.";
            }

            const libelle = champ.id === "nom" ? "nom" : "prénom";
            if (valeur === "") {
                return "Indiquez votre " + libelle + ".";
            }
            return formatNom.test(valeur) ? "" : "Le " + libelle + " ne doit contenir que des lettres (50 au maximum).";
        }

        const champs = [document.getElementById("nom"), document.getElementById("prenom"), document.getElementById("telephone")];

        // quand le client quitte un champ déjà en erreur, on revérifie (l'erreur disparaît une fois corrigé)
        champs.forEach(function (champ) {
            champ.addEventListener("blur", function () {
                if (champ.getAttribute("aria-invalid") === "true") {
                    afficherErreur(champ, verifierChamp(champ));
                }
            });
        });

        formulaire.addEventListener("submit", function (evenement) {
            // 1. contrôle des champs ; on place le curseur sur le premier champ en erreur
            let premierChampFaux = null;
            champs.forEach(function (champ) {
                const message = verifierChamp(champ);
                afficherErreur(champ, message);
                if (message && !premierChampFaux) {
                    premierChampFaux = champ;
                }
            });

            const panier = lirePanier();
            if (premierChampFaux || panier.length === 0) {
                evenement.preventDefault(); // on bloque l'envoi
                if (premierChampFaux) {
                    premierChampFaux.focus();
                }
                return;
            }

            // 2. le panier part en JSON dans le champ caché (seuls id, option et quantité
            //    seront utilisés par le serveur : il relit les noms et les prix dans la base)
            document.getElementById("champPanier").value = JSON.stringify(panier);

            // 3. un seul envoi
            const bouton = document.getElementById("boutonValider");
            bouton.disabled = true;
            bouton.textContent = "Envoi en cours…";
        });
    }

    // Si le panier change dans un autre onglet (ajout depuis la carte ouverte
    // à côté), le navigateur envoie l'événement « storage » : on redessine.
    window.addEventListener("storage", function (evenement) {
        if (evenement.key === CLE_PANIER) {
            afficherPanier();
        }
    });
});
