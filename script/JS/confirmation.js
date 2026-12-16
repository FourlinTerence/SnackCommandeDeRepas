// ============================================================
// confirmation.js — page « Commande confirmée » (confirmation.php)
//
// La commande est enregistrée : on vide le panier du navigateur
// (viderPanier() vient de panier.js, chargé juste avant).
//
// Ce code était écrit directement dans la page (<script> … </script>).
// Il est dans un fichier à part pour que la règle de sécurité
// « Content-Security-Policy » du fichier .htaccess puisse interdire
// tout JavaScript écrit dans les pages : si un pirate arrivait un jour
// à glisser du code dans une page, le navigateur refuserait de l'exécuter.
// ============================================================

viderPanier();
