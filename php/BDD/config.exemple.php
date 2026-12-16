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

// Créneaux de commande (horaires dans php/Creneau.php)
// Le créneau du soir (16 h-19 h) est « à confirmer » dans le MVP : false pour le couper.
define('CRENEAU_SOIR_ACTIF', true);

// TESTS EN LOCAL UNIQUEMENT : 'midi' ou 'soir' force l'ouverture des commandes
// à n'importe quelle heure. '' = horaires réels. Ignoré si MODE_DEVELOPPEMENT vaut false.
define('CRENEAU_FORCE', '');
