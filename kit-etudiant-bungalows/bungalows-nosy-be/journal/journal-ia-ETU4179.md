# Journal d'usage de l'IA individuel

**Nom et prénom :** DUPONT Houssena
**Numéro étudiant :** ETU4179
**Binôme avec :** RAKOTOMANGA Mialy Steeven (ETU4112)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 11h00 | Kilo (kilo-auto/free) | Condition de chevauchement R2 : `arrivee < depart AND depart > arrivee` | Gardée | Utilisé tel quel pour la requête SQL Disponibilite::estDisponible | 4 cas du TP testés : Ylang 14→16 refusé, 16→18 accepté, 13→15 refusé, 12→16 refusé | `674eb21` |
| 2 | 11h30 | Kilo (kilo-auto/free) | Structure classe Disponibilite avec requête SQL comptant conflits (réservations + fermetures) | Gardée | Ajout paramètre `$idReservationIgnorer` pour modification future | Test unitaire avec Base::enMemoire et curl sur POST /devis | `674eb21` |
| 3 | 14h00 | Kilo (kilo-auto/free) | Calcul acompte R12 : 30% net arrondi millier supérieur, net entier si arrivée < 7 jours | Modifiée | Vérifié la formule `intdiv($trente + 999, 1000) * 1000` | 8 exemples du TP (A à H) : tous conformes | `47623a5` |
| 4 | 14h30 | Kilo (kilo-auto/free) | Implémentation Reservation::creer avec BEGIN IMMEDIATE (R15) | Gardée | Recalcul du devis dans la méthode, revérif disponibilité dans transaction | Test double réservation Ylang 20→27 jan : 1er OK, 2e refusé | `d473d2b` |
| 5 | 15h30 | Kilo (kilo-auto/free) | Script concurrence.php : démonstration sans verrou vs BEGIN IMMEDIATE | Gardée | Deux connexions PDO séparées, scénario 1 et 2 | Scénario 1 : double résa (id 11, 12) ; Scénario 2 : 2e refusé | `e922678` |

## Bilan personnel (trois à cinq lignes)

1. L'IA a proposé `<=` pour le chevauchement initialement. Je l'ai repéré avec le tableau fait à la main avant de coder : le cas « 10→14 et 14→16 » devait donner « pas de chevauchement » (départ = arrivée).
2. J'ai compris pourquoi la comparaison de textes `AAAA-MM-JJ` fonctionne pour les dates sans conversion en DateTime.
3. R14 : seule la nuit d'arrivée décide de la saison de l'annulation, pas le reste du séjour.
4. R15 : la vérification de disponibilité DOIT être dans la transaction BEGIN IMMEDIATE, sinon il y a une course conditionnelle entre le check et l'insert.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
