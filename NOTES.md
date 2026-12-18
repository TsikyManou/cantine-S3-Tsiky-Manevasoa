# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |RANDRIAMANANA Tsiky Manovontsoa | ETU 004847| TsikyManou |
| Étudiant B | ANDRIAMANDIMBY Manevasoa| ETU 004786 | ManevaSoa0910 |

Adresse du dépôt public : https://github.com/TsikyManou/Examen-S3-Cantine

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---
Organisation du code : Nous avons choisi de placer les routes et les traitements dans public/index.php, tandis que l'affichage reste dans views/accueil.php. Cela permet de séparer le traitement des données et l'affichage.

Validation des réservations : Nous avons décidé de vérifier les règles dans un ordre fixe : R1, R2, R3 puis R4. Ainsi, lorsqu'une réservation ne respecte pas plusieurs règles, le site affiche uniquement la première erreur rencontrée.

Disponibilité : Nous avons utilisé une requête SQL pour calculer les couverts déjà réservés chaque jour. Les réservations annulées ne sont pas comptabilisées, car elles ne doivent plus bloquer les places disponibles.

Gestion des dates : Nous avons choisi de transmettre la date du jour par le formulaire au lieu d'utiliser directement l'horloge du serveur. Cela permet de tester facilement différentes situations avec des dates précises.

Gestion de l'argent : Nous avons choisi de conserver les montants en nombres entiers en Ariary afin d'éviter les erreurs de calcul liées aux nombres décimaux.

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur ne suffisent pas, car un utilisateur peut les contourner ou envoyer directement des données incorrectes au serveur. Il faut donc vérifier les informations en PHP pour garantir que les données enregistrées sont correctes.
2. Cette règle est appliquée dans la requête SQL de la classe Disponibilite, avec la condition statut = 'confirmee'. Si on oubliait cette condition, les réservations annulées seraient comptabilisées et la cantine pourrait refuser des réservations alors qu'il reste encore des places.
3. L'ordre fixe permet d'afficher une seule erreur, de manière claire et prévisible. Par exemple, si le nom du client est vide et que la date de début est invalide, R1 s'affiche en premier, car les validations R1 sont effectuées avant R2.

### Niveau 2

1. On utilise des nombres entiers pour éviter les erreurs de précision dans les calculs d'argent. En PHP, l'expression 0.1 + 0.2 == 0.3 renvoie false, car les nombres décimaux ne sont pas toujours représentés exactement en mémoire. En utilisant des entiers en Ariary et intdiv() pour les divisions, on obtient des résultats plus fiables.
2. Nous avons choisi de changer le statut en annulee au lieu de supprimer la réservation. Cela permet de conserver l'historique des réservations et de connaître le montant du remboursement effectué. Si on supprimait la ligne, on perdrait notamment les informations sur le client et la réservation, ainsi que les informations sur son annulation.
3. Passer la date du jour en paramètre permet de contrôler la date utilisée pendant les tests. Premièrement, on peut tester facilement des situations passées ou futures sans attendre le jour concerné. Deuxièmement, les tests donnent toujours les mêmes résultats, quelle que soit la date réelle du serveur.
