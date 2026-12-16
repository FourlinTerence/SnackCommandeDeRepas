<?php
// Petites fonctions d'affichage utilisées par plusieurs pages

// 11.5 -> « 11,50 € »
function formatPrix($prix)
{
    return number_format((float) $prix, 2, ',', ' ') . ' €';
}

// Date du jour en français, ex. « mardi 16 décembre »
// (sans l'extension intl, qui n'est pas toujours activée chez l'hébergeur)
function dateDuJour()
{
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    return $jours[(int) date('w')] . ' ' . date('j') . ' ' . $mois[(int) date('n') - 1];
}

// « 0692987654 » -> « 0692 98 76 54 » ; les autres formats (+262...) restent tels quels
function formatTelephone($telephone)
{
    if (preg_match('/^0[0-9]{9}$/', $telephone)) {
        return substr($telephone, 0, 4) . ' ' . substr($telephone, 4, 2) . ' ' . substr($telephone, 6, 2) . ' ' . substr($telephone, 8, 2);
    }
    return $telephone;
}
