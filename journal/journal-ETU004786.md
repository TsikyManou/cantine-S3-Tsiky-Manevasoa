# Journal de travail : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ETU<numéro>.md` (avec votre numéro d'étudiant), puis remplissez-le au fil du travail.

- **Nom et prénom** : ANDRIAMANDIMBY Manevasoa
- **Numéro d'étudiant** : ETU004786
- **Rôle dans le binôme** : B
- **Dépôt** : https://github.com/TsikyManou/Examen-S3-Cantine
- **Binôme** : RANDRIAMANANA Tsiky Manovontsoa

## Journal des taches

Une ligne par tache (ou par correction importante).

| Date | Tache | Hash du commit | Jeux d'essai verifies (numeros) | Relecture croisee (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | T3 : delai R3 et disponibilite R4 | a remplir | N1-15 a N1-24 | A et B ont relu, remarque: il y a eu quelques conflits dans les index de A et B|
| 2026-12-18 | T5 : calcul du montant R5 R6 R7 + branchement R3 R4 dans la route | a remplir | N2-01 a N2-09 |relu par A et B|
| | | | | |

## Difficultes rencontrees

Pour tester mon code sur le site il fallait la route POST /reserver, mais c'est le role de A. Au debut j'avais une erreur 404 quand je cliquais sur Reserver. J'ai mis une route temporaire dans l'index juste pour tester, puis j'ai remis l'index comme avant. Quand A a pousse sa route, j'ai fait git pull et j'ai ajoute R3, R4 et le calcul du prix dedans. Maintenant ca marche.

## Apprentissages

Une reservation annulee ne doit pas compter dans les places, et il faut verifier la place jour par jour. Un fichier avec juste des fonctions ne marche pas tout seul dans le navigateur, il faut qu'une route l'appelle. Pour l'argent il faut rester en entiers avec intdiv, et faire le calcul dans l'ordre : base, majoration, remise, arrondi.
