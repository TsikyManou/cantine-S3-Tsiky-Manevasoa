
<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    // 1. Lire les informations du formulaire.
    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';
    $dateJour = $_POST['date_jour'] ?? '';

    $sql = "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin,
             montant, statut, date_reservation)
            VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin,
             0, 'confirmee', :date_reservation)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':date_reservation' => $dateJour
    ]);

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => 'Réservation enregistrée avec succès !',
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $dateJour,
    ]);
});

Flight::start();
