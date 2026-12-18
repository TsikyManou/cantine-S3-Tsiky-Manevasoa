
<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Route pour afficher la page d'accueil
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});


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

    elseif (
        !preg_match('/^[0-9]+$/D', $couverts)
        || (int) $couverts < 1
        || (int) $couverts > 50
    ) {

        $message = 'R1 : Le nombre de couverts doit être un entier entre 1 et 50.';
        $type = 'erreur';

    }

    else {

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM menus WHERE code = :menu'
        );

        $stmt->execute([':menu' => $menu]);

        if ((int) $stmt->fetchColumn() === 0) {
            $message = 'R1 : Le menu sélectionné n’existe pas.';
            $type = 'erreur';
        }
    }

    if ($message === null) {

        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin)
        ) {

            $message = 'R2 : Format de date invalide. Utilisez AAAA-MM-JJ.';
            $type = 'erreur';

        } else {

            $debut = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $dateDebut
            );

            $erreursDebut = DateTimeImmutable::getLastErrors();

            $fin = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $dateFin
            );

            $erreursFin = DateTimeImmutable::getLastErrors();

            $debutValide = $debut !== false
                && (
                    $erreursDebut === false
                    || (
                        $erreursDebut['warning_count'] === 0
                        && $erreursDebut['error_count'] === 0
                    )
                )
                && $debut->format('Y-m-d') === $dateDebut;

            $finValide = $fin !== false
                && (
                    $erreursFin === false
                    || (
                        $erreursFin['warning_count'] === 0
                        && $erreursFin['error_count'] === 0
                    )
                )
                && $fin->format('Y-m-d') === $dateFin;


            if (!$debutValide || !$finValide) {

                $message = 'R2 : Une ou plusieurs dates sont invalides.';
                $type = 'erreur';

            }

            elseif ($fin < $debut) {

                $message = 'R2 : La date de fin ne peut pas être avant le début.';
                $type = 'erreur';

            }

            else {

                $duree = $debut->diff($fin)->days + 1;

                if ($duree > 5) {
                    $message = 'R2 : La réservation ne peut pas dépasser 5 jours.';
                    $type = 'erreur';
                }
            }
        }
    }
    // Vérification de la règle R3
    if ($message === null) {

        $message = Disponibilite::verifierR3(
            $dateJour,
            $dateDebut
        );

        if ($message !== null) {
            $type = 'erreur';
        }
    }

    // Vérification de la règle R4
    if ($message === null) {

        $message = Disponibilite::verifierR4(
            $pdo,
            $dateDebut,
            $dateFin,
            (int) $couverts
        );

        if ($message !== null) {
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


Flight::route('POST /annuler/@id', function (string $id) {

    $pdo = Database::connexion();

    $dateJour = $_POST['date_jour'] ?? '';

    $message = null;
    $type = 'erreur';

    // Vérifier le numéro de réservation
    if (!ctype_digit($id)) {
        $message = 'R8 : Numéro de réservation inconnu.';
    } else {

        $stmt = $pdo->prepare(
            'SELECT * FROM reservations WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            $message = 'R8 : Numéro de réservation inconnu.';
        }

        elseif ($reservation['statut'] === 'annulee') {
            $message = 'R8 : Cette réservation est déjà annulée.';
        }

        else {

            $jour = DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
            $debut = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $reservation['date_debut']
            );

            if (
                !$jour || !$debut
                || $jour->format('Y-m-d') !== $dateJour
            ) {
                $message = 'R8 : Date du jour invalide.';
            }

            else {

                $ecart = (int) $jour->diff($debut)->format('%r%a');

                if ($ecart < 0) {
                    $message = 'R8 : Cette réservation a déjà commencé.';
                }

                else {

                    if ($ecart >= 7) {
                        $pourcentage = 100;
                    } elseif ($ecart >= 3) {
                        $pourcentage = 50;
                    } else {
                        $pourcentage = 0;
                    }

                    $remboursement = intdiv(
                        (int) $reservation['montant'] * $pourcentage,
                        100
                    );

                    $stmt = $pdo->prepare(
                        "UPDATE reservations
                         SET statut = 'annulee',
                             date_annulation = :date_annulation,
                             remboursement = :remboursement
                         WHERE id = :id AND statut = 'confirmee'"
                    );

                    $stmt->execute([
                        ':date_annulation' => $dateJour,
                        ':remboursement' => $remboursement,
                        ':id' => $id
                    ]);

                    if ($stmt->rowCount() === 1) {
                        $type = 'succes';
                        $message = 'Annulation effectuée. Remboursement : '
                            . number_format($remboursement, 0, '', ' ')
                            . ' Ar (' . $pourcentage . ' %).';
                    } else {
                        $message = 'R8 : Cette réservation ne peut pas être annulée.';
                    }
                }
            }
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $dateJour
    ]);
});

Flight::start();
