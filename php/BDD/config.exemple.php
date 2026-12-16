<?php
// Modèle de configuration.
// Copier ce fichier en « config.php » (même dossier) puis remplir les valeurs.
// config.php n'est pas envoyé sur Git : il contient les identifiants de la base.

// Base de données
// XAMPP       : localhost / snack_ti_payet / root / (vide)
// InfinityFree : valeurs données dans le panneau « MySQL Databases »
define('BDD_HOTE', 'localhost');
define('BDD_NOM', 'snack_ti_payet');
define('BDD_UTILISATEUR', 'root');
define('BDD_MOT_DE_PASSE', '');

// true en local : affiche le détail des erreurs. false en ligne.
define('MODE_DEVELOPPEMENT', true);

// Heure de La Réunion (UTC+4, sans heure d'été) pour les créneaux et les commandes du jour
define('FUSEAU_HORAIRE', 'Indian/Reunion');
define('DECALAGE_HORAIRE_SQL', '+04:00');
