// Vérifie la syntaxe des fichiers JavaScript donnés, sans les exécuter
// (utilisé par tests/regression.php : un seul lancement de Node pour tous les fichiers)
//   node tests/verifierSyntaxe.js script/JS/carte.js script/JS/panier.js ...
const fs = require("fs");
const vm = require("vm");

let erreurs = 0;

for (const fichier of process.argv.slice(2)) {
    try {
        // compile le fichier comme le navigateur (script classique), sans le lancer
        new vm.Script(fs.readFileSync(fichier, "utf8"), { filename: fichier });
    } catch (erreur) {
        console.log(fichier + " : " + erreur.message);
        erreurs++;
    }
}

process.exit(erreurs > 0 ? 1 : 0);
