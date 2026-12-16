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
