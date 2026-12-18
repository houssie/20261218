# Notes du binôme

**Binôme :** RAKOTOMANGA Mialy Steeven (ETU4112) et DUPONT Houssena (ETU4179)  
**Groupe / classe :** Groupe-A/S5

## Répartition du travail

| Niveau | Personne A — Steeven | Personne B — Houssena |
|---|---|---|
| 1 | Validation de la demande : R1, R3, R4 | Disponibilité : R2 |
| 2 | Saisons, week-end et séjour minimal : R5 à R7 | Remises, taxe et acompte : R8 à R12 |
| 3 | Annulation : R13, R14 | Réservation sûre : R9, R15 |

## Architecture choisie

| Classe | Rôle |
|---|---|
| `Base` | Ouvre les connexions SQLite et initialise le schéma et les données de démonstration. |
| `Dates` | Lit une date réelle, calcule un écart en jours, ajoute des jours et liste les nuits. |
| `ValidationDates` | Vérifie les dates réelles, l’arrivée non passée et l’ordre arrivée/départ. |
| `ValidationCapacite` | Calcule les places utilisées avec `adultes + plafond(enfants / 2)`. |
| `ValidationSejour` | Vérifie la présence d’un adulte et la durée maximale de 30 nuits. |
| `Disponibilite` | Recherche les réservations et fermetures qui chevauchent une demande avec une requête SQL. |
| `Tarification` | Détermine les saisons, les majorations de week-end, les prix par nuit et la durée minimale. |

Les routes restent dans `public/index.php`. Elles récupèrent les données, appellent les classes métier et transmettent le résultat à `app/views/accueil.php`.

## Cas limites repérés

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-02-30` | Refuser comme date inexistante | Test de `ValidationDates` |
| 2 | R1 | Arrivée le jour simulé | Autoriser l’arrivée le jour même | Test avec arrivée et jour `2026-12-18` |
| 3 | R1/R2 | Départ le jour de l’arrivée d’un autre séjour | Autoriser, car aucune nuit n’est commune | Condition `arrivee_existante < depart_demande AND depart_existante > arrivee_demande` |
| 4 | R3 | 2 adultes et 1 enfant dans un bungalow de 2 places | Refuser : 3 places utilisées | Test Vanille/Ylang avec `ValidationCapacite` |
| 5 | R4 | 0 adulte | Refuser, même si la capacité totale serait suffisante | Test de `ValidationSejour` |
| 6 | R4 | Séjour de 30 puis 31 nuits | Accepter 30, refuser 31 | Test de `verifierDureeMaximale()` |
| 7 | R5/R6 | Nuit du vendredi en haute saison | Multiplier 150 % par 120 % | 16 juillet : 324 000 Ar pour Vanille |
| 8 | R7 | Séjour du 24 au 27 décembre | Refuser car 3 nuits sont inférieures au minimum de 5 | Test de `verifierDureeMinimale()` |

## Table de décision de l’annulation

| Jours avant l’arrivée | Arrivée hors haute saison | Arrivée en haute saison |
|---|---:|---:|
| 14 ou plus / 28 ou plus | 0 % | 0 % |
| 7 à 13 / 14 à 27 | 30 % | 30 % |
| 2 à 6 / 4 à 13 | 70 % | 70 % |
| 0 ou 1 / 0 à 3, ou arrivée dépassée | 100 % | 100 % |

La haute saison est déterminée uniquement par la nuit d’arrivée. La pénalité est calculée sur le net, puis le remboursement et le reste dû sont calculés à partir du montant versé.

## Réponses aux questions

### Question 1

Deux séjours se chevauchent si leurs périodes ouvertes ont une nuit en commun. La condition est :

```sql
arrivee_existante < depart_demande
AND depart_existante > arrivee_demande
```

Les bornes sont strictes : un départ le 14 et une arrivée le 14 ne se chevauchent pas.

### Question 2

Une arrivée le jour du départ est possible car le jour du départ ne correspond pas à une nuit réservée. Dans un hôtel, un client peut quitter sa chambre le matin et un autre client peut arriver dans cette chambre après le nettoyage le même jour.

### Question 3

« Non cumulable » signifie que la remise existe mais qu’une autre remise plus avantageuse est choisie. Dans l’exemple C, la remise de fidélité est possible, mais la remise longue durée de 10 % est plus forte que la remise de fidélité de 8 %.

« Non applicable » signifie que la condition de la remise n’est pas remplie. Dans l’exemple E, le séjour contient une nuit de haute saison ; la remise de fidélité est donc interdite par R9.

### Question 4

La taxe vaut 2 000 Ar par adulte et par nuit, mais seulement pendant les 7 premières nuits. Pour 2 adultes et 14 nuits :

```text
2 adultes × 7 nuits × 2 000 Ar = 28 000 Ar
```

### Question 5

Le 14 juillet est en saison moyenne. Une annulation 13 jours avant l’arrivée donne donc une pénalité de 30 %.

Le 15 juillet est en haute saison. Les seuils sont doublés : 13 jours avant l’arrivée appartient au palier haute saison de 4 à 13 jours, qui donne une pénalité de 70 %.

### Question 6

Supprimer la réservation ferait perdre notamment :

- l’historique du séjour et la preuve qu’il a existé ;
- le montant net, le montant versé, la pénalité et le remboursement.

La réservation doit donc rester dans la base avec le statut `ANNULEE`.

### Question 7

Sans verrou, deux clients peuvent suivre cette séquence :

```text
Client A : vérifie que le bungalow est libre
Client B : vérifie que le bungalow est libre
Client A : insère sa réservation
Client B : insère aussi sa réservation
```

Les deux vérifications ont été faites avant les insertions et voient donc le bungalow libre. Une double réservation est possible.

Avec `BEGIN IMMEDIATE`, le premier client verrouille immédiatement la base pour les écritures. Le second client doit attendre ou recevoir une erreur de verrouillage ; il ne peut pas faire sa vérification puis son insertion en parallèle.

## Bogue le plus instructif

Le symptôme était une erreur dans la route `/devis` lors de l’appel de la disponibilité. La classe `Disponibilite` existait, mais la route utilisait `$db`, `$idBungalow`, `$arrivee` et `$depart` avant de les définir. La correction a consisté à appeler la disponibilité après les validations de dates, à ouvrir la base et à utiliser les valeurs de `$saisie`. Cette correction respecte aussi l’ordre demandé : les dates invalides, la durée, les adultes et la capacité sont contrôlés avant la disponibilité.

## État du projet

Les règles R1 à R7 et la disponibilité R2 sont documentées et testées. Les parties opérationnelles du niveau 3, notamment l’annulation R13/R14 et la réservation transactionnelle R15, doivent être complétées et testées avant de déclarer le projet entièrement terminé.
