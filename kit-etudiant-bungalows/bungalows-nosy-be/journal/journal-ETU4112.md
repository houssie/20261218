# Journal de bord individuel

**Nom et prénom :** RAKOTOMANGA Mialy Steeven  
**Numéro étudiant :** ETU004112  
**Binôme avec :** DUPONT Houssena (ETU004179)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d’essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h55 | 1 | R1 — Validation des dates | `794534b` | Date invalide, arrivée passée, arrivée le jour même, départ égal ou antérieur | Validation progressive des dates ajoutée dans `ValidationDates` |
| 2 | 18/12 12h20 | 1 | R3 — Validation de la capacité | `9676336` | Vanille 2 adultes / 1 enfant refusé ; Vanille 2 adultes / 4 enfants accepté | Arrondi supérieur appliqué pour les enfants |
| 3 | 18/12 12h29 | 1 | R4 — Adultes et durée maximale | `04822ac` | Aucun adulte refusé ; 30 nuits accepté ; 31 nuits refusé | Les erreurs adulte et capacité peuvent se cumuler |
| 4 | 18/12 13h10 | 2 | R5 — Détermination des saisons | `dcfdb66` | Bornes du 5 janvier, 1er mai, 15 juillet, 15 septembre et 15 décembre | Coefficients 100 %, 120 % et 150 % vérifiés |
| 5 | 18/12 13h33 | 2 | R6 — Week-end et prix d’une nuit | `29d7b83` | 4 février : 180 000 Ar ; 5 février : 216 000 Ar ; 16 juillet : 324 000 Ar | Prix calculé avec saison et majoration du vendredi/samedi |
| 6 | 18/12 13h37 | 2 | R7 — Durée minimale du séjour | `b529885` | Noël : 5 nuits minimum ; haute saison : 3 nuits minimum ; séjour normal accepté | Le départ est exclu du nombre de nuits |
| 7 | 18/12 14h52 | 3 | R13 — Calcul de la pénalité d’annulation | `00849fd` | 14 jours : 0 % ; 7 jours : 30 % ; 5 jours : 70 % | Pénalité calculée sur le net, avec remboursement et reste dû |
| 8 | 18/12 14h52 | 3 | R14 — Seuils doublés en haute saison | `00849fd` | Arrivée le 14 juillet à 13 jours : 30 % ; arrivée le 15 juillet à 13 jours : 70 % | R14 a été implémenté et vérifié dans le même commit que R13 |

## Relectures croisées

À la fin de chaque niveau, relire le code du binôme et noter une remarque vérifiable.

| Niveau | Hash relu | Remarque faite à l’autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `674eb21` | La disponibilité utilise une requête SQL avec les bornes strictes, ignore les réservations annulées et prend les fermetures en compte. J’ai demandé de vérifier que cet appel arrive après les validations R1/R3/R4. | `0550de2` |
| 2 | `47623a5` | Les règles R8 à R12 sont séparées dans `Devis.php`, ce qui rend les remises, la taxe et l’acompte lisibles. J’ai demandé de vérifier les exemples B, D, F et G du sujet après intégration avec le prix des nuits. | À compléter après la relecture finale |
| 3 | `0550de2` | La route `/reserver` est encore temporaire et la transaction `BEGIN IMMEDIATE` n’est pas encore présente. Il faut terminer R15 et ajouter la preuve de concurrence avant de valider le niveau 3. | À faire |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau1` | `04822ac` |
| 2 | `niveau2` | `b529885` |
| 3 | `niveau3` | `00849fd` |
