<?php
// Outils de sécurité (méthodes statiques, voir docs/07-modelisation.md)
// Pour l'instant : l'échappement de l'affichage. Session, jeton CSRF et mode
// administrateur seront ajoutés avec la commande et la connexion du gérant.

class Securite
{
    // Fonction à utiliser pour TOUT texte venant de la base ou du client affiché dans la page
    public static function echapper($texte)
    {
        return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
    }
}
