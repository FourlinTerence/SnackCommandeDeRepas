// ============================================================
// confirmerAction.js — demande de confirmation avant une action définitive
//
// Tout formulaire qui a un attribut data-confirmer="Question ?" affiche
// cette question avant l'envoi. Si le gérant répond « Annuler », le
// formulaire n'est pas envoyé.
//   Exemple : <form ... data-confirmer="Supprimer la commande n° 5 ?">
//
// Un seul écouteur sur tout le document (« délégation ») : il marche aussi
// pour les formulaires ajoutés plus tard par commandesDuJour.js.
// ============================================================

document.addEventListener("submit", function (evenement) {
    const formulaire = evenement.target;
    const question = formulaire.dataset.confirmer;

    // confirm() affiche la boîte « OK / Annuler » du navigateur et renvoie true ou false
    if (question && !confirm(question)) {
        evenement.preventDefault(); // le gérant a annulé : rien n'est envoyé
    }
});
