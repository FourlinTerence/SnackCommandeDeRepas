<?php
// Script d'action du bouton « Se déconnecter » (barre du mode administrateur)
// En POST avec jeton : un simple lien piégé sur un autre site ne peut pas déconnecter le gérant.
require_once '../Securite.php';

Securite::demarrerSession();
Securite::exigerAdmin();

Securite::deconnecterAdmin();

header("Location: ../../index.php");
exit;
