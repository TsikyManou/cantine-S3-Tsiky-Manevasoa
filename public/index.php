
<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');


Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    $client = trim($_POST['client'] ?? '');
    $menu = trim($_POST['menu'] ?? '');
    $couverts = trim($_POST['couverts'] ?? '');
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';
    $dateJour = $_POST['date_jour'] ?? '';

    $saisie = [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couverts,
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin
    ];

    $message = null;
    $type = 'succes';

    preg_match_all('/./us', $client, $caracteres);
    $longueur = count($caracteres[0]);

    if ($longueur < 1 || $longueur > 40) {
        $message = 'R1 : Le nom du client doit contenir entre 1 et 40 caractères.';
        $type = 'erreur';
    }

    elseif (!preg_match('/^[0-9]+$/D', $couverts)
        || (int) $couverts < 1
        || (int) $couverts > 50) {
        $message = 'R1 : Le nombre de couverts doit être un entier entre 1 et 50.';
        $type = 'erreur';
    }

    else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :menu');
        $stmt->execute([':menu' => $menu]);

        if ((int) $stmt->fetchColumn() === 0) {
            $message = 'R1 : Le menu sélectionné n’existe pas.';
            $type = 'erreur';
        }
    }

    if ($message !== null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),
            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour
        ]);
        return;
    }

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
        ':couverts' => (int) $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':date_reservation' => $dateJour
    ]);

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => 'Réservation enregistrée avec succès !',
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $dateJour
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
