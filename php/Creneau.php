<?php
// Créneaux de commande en ligne (méthodes statiques, voir docs/08-modelisation.md)
//   midi : 9 h - 11 h
//   soir : 16 h - 19 h (si CRENEAU_SOIR_ACTIF vaut true dans config.php)
require_once __DIR__ . '/BDD/config.php';
require_once __DIR__ . '/ModeTest.php';

// En ligne (MODE_DEVELOPPEMENT à false) : les erreurs PHP sont écrites dans le journal
// du serveur mais jamais affichées. Un message d'erreur montre des chemins de fichiers
// ou des requêtes SQL, utiles à un pirate.
ini_set('display_errors', MODE_DEVELOPPEMENT ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set(FUSEAU_HORAIRE);

class Creneau
{
    // heures au format « HH:MM » : on peut les comparer directement comme du texte
    const MIDI_DEBUT = '09:00';
    const MIDI_FIN = '11:00';
    const SOIR_DEBUT = '16:00';
    const SOIR_FIN = '19:00';

    // Fonction qui donne le créneau ouvert maintenant : 'midi', 'soir' ou null (fermé)
    // La fin est exclue : à 11:00 pile, c'est fermé.
    public static function creneauActuel()
    {
        // tests de régression : créneau imposé par le script de test (voir php/ModeTest.php)
        $creneauImpose = ModeTest::creneauImpose();
        if ($creneauImpose !== null) {
            return $creneauImpose === 'ferme' ? null : $creneauImpose;
        }

        // en local, on peut forcer l'ouverture pour tester (voir config.php)
        if (MODE_DEVELOPPEMENT && in_array(CRENEAU_FORCE, ['midi', 'soir'], true)) {
            return CRENEAU_FORCE;
        }

        $heure = date('H:i');

        if ($heure >= self::MIDI_DEBUT && $heure < self::MIDI_FIN) {
            return 'midi';
        }
        if (CRENEAU_SOIR_ACTIF && $heure >= self::SOIR_DEBUT && $heure < self::SOIR_FIN) {
            return 'soir';
        }
        return null;
    }

    // Fonction qui dit si les commandes sont ouvertes maintenant
    public static function estOuvert()
    {
        return self::creneauActuel() !== null;
    }

    // Fonction qui donne les horaires en texte (avec <strong>, texte fixe donc sans risque)
    public static function texteHoraires()
    {
        $texte = 'de <strong>' . self::heureLisible(self::MIDI_DEBUT) . ' à ' . self::heureLisible(self::MIDI_FIN) . '</strong> pour le midi';

        if (CRENEAU_SOIR_ACTIF) {
            $texte .= ' et de <strong>' . self::heureLisible(self::SOIR_DEBUT) . ' à ' . self::heureLisible(self::SOIR_FIN) . '</strong> pour le soir';
        }
        return $texte;
    }

    // Fonction qui donne une phrase d'état : « ouvertes jusqu'à 11 h » ou « reprennent à 16 h »
    public static function texteEtat()
    {
        $creneau = self::creneauActuel();

        if ($creneau === 'midi') {
            return "Commandes ouvertes jusqu'à " . self::heureLisible(self::MIDI_FIN);
        }
        if ($creneau === 'soir') {
            return "Commandes ouvertes jusqu'à " . self::heureLisible(self::SOIR_FIN);
        }

        // fermé : on cherche la prochaine ouverture
        $heure = date('H:i');
        if ($heure < self::MIDI_DEBUT) {
            return 'Commandes fermées · ouverture à ' . self::heureLisible(self::MIDI_DEBUT);
        }
        if (CRENEAU_SOIR_ACTIF && $heure < self::SOIR_DEBUT) {
            return 'Commandes fermées · ouverture à ' . self::heureLisible(self::SOIR_DEBUT);
        }
        return 'Commandes fermées · ouverture demain à ' . self::heureLisible(self::MIDI_DEBUT);
    }

    // '09:00' -> « 9 h », '16:30' -> « 16 h 30 »
    private static function heureLisible($heure)
    {
        [$h, $m] = explode(':', $heure);
        return (int) $h . ' h' . ($m === '00' ? '' : ' ' . $m);
    }
}
