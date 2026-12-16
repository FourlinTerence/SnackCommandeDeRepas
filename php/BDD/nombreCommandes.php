<?php
// Petit service JSON appelé chaque minute par script/JS/commandesDuJour.js :
// renvoie le nombre de commandes du jour et le plus grand numéro, pour savoir
// si une nouvelle commande est arrivée (sans recharger toute la page).
//   Réponse : {"nombre": 4, "dernierId": 12}
// Lecture seule : pas de jeton CSRF, mais réservé au gérant (403 sinon).
require_once 'GestionCommandes.php';
require_once '../Securite.php';

Securite::demarrerSession();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!Securite::estAdmin()) {
    http_response_code(403);
    echo json_encode(['erreur' => 'non connecté']);
    exit;
}

$connexion = new MaConnexion();
echo json_encode((new GestionCommandes($connexion))->compterCommandesDuJour());
