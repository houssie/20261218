# Journal d’usage de l’IA individuel

**Nom et prénom :** RAKOTOMANGA Mialy Steeven  
**Numéro étudiant :** ETU004112  
**Binôme avec :** DUPONT Houssena (ETU004179)

## Règle

L’usage d’un assistant IA est déclaré ci-dessous. Le code a été relu, testé et compris avant d’être conservé. Je reste responsable du code livré.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Mes modifications | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12 | Codex, GPT-5 | Lire le sujet et résumer les responsabilités de la personne A | Gardée et adaptée | Création d’un TODO séparé pour R1, R3, R4, R5, R6, R7, R13 et R14 | Comparaison avec `tp-etudiant.md` | `9ff9bc6` |
| 2 | 18/12 11h41 | Codex, GPT-5 | Ajouter les routes demandées par le sujet | Modifiée | Routes `POST /devis`, `POST /reserver` et `POST /annuler/@id` ajoutées puis adaptées au projet | `php -l public/index.php` | `e6291a7` |
| 3 | 18/12 11h55 | Codex, GPT-5 | Implémenter la validation des vraies dates de R1 | Gardée | Création de `ValidationDates` et contrôle du format/date réelle dans `/devis` | `2027-02-30` et `2027-2-05` refusées ; date valide acceptée | `794534b` |
| 4 | 18/12 | Codex, GPT-5 | Ajouter le refus d’une arrivée passée et d’un départ incorrect | Gardée et comprise | Arrivée passée refusée ; arrivée le jour même acceptée ; départ égal ou antérieur refusé | Tests passé, jour même, départ égal, départ avant et départ après | `794534b` |
| 5 | 18/12 12h20 | Codex, GPT-5 | Implémenter R3 sur la capacité des bungalows | Gardée | Création de `ValidationCapacite` avec `adultes + plafond(enfants / 2)` | Vanille 2/1 refusé ; Vanille 2/4 accepté ; Vanille 2/5 refusé | `9676336` |
| 6 | 18/12 | Codex, GPT-5 | Vérifier la disponibilité R2 avant de poursuivre R3 | Modifiée | La classe `Disponibilite` a été vérifiée ; son branchement dans `/devis` a été corrigé pour définir les variables et exécuter R2 après les validations | Réservations qui se chevauchent refusées ; bornes départ/arrivée respectées | `0550de2` |
| 7 | 18/12 12h29 | Codex, GPT-5 | Implémenter R4 : au moins un adulte et maximum 30 nuits | Gardée | Création de `ValidationSejour` ; erreurs adulte et capacité regroupées ; durée maximale ajoutée | 0 adulte refusé ; 30 nuits accepté ; 31 nuits refusé | `04822ac` |
| 8 | 18/12 13h10 | Codex, GPT-5 | Implémenter R5 avec les coefficients de saison | Gardée | Création de `Tarification::coefficientSaison()` | Bornes du 5 janvier, 1er mai, 15 juillet, 15 septembre et 15 décembre vérifiées | `dcfdb66` |
| 9 | 18/12 13h33 | Codex, GPT-5 | Implémenter R6 avec le week-end et le prix par nuit | Gardée | Ajout du coefficient vendredi/samedi, de `prixNuit()` et du détail nuit par nuit dans `/devis` | 4 février : 180 000 Ar ; 5 février : 216 000 Ar ; 16 juillet : 324 000 Ar | `29d7b83` |
| 10 | 18/12 13h37 | Codex, GPT-5 | Implémenter R7 sur la durée minimale | Gardée et comprise | Détection Noël, haute saison et contrôle du minimum de 5, 3 ou 1 nuit | Noël 3 nuits refusé ; haute saison 2 nuits refusé ; séjour normal accepté | `b529885` |
| 11 | 18/12 14h52 | Codex, GPT-5 | Implémenter R13 : calculer la pénalité, le remboursement et le reste dû | Gardée | Création de `Annulation` et ajout du traitement de la route `/annuler/@id` | Net 456 000 Ar et versé 137 000 Ar : pénalités 0 %, 30 % et 70 % vérifiées | `00849fd` |
| 12 | 18/12 14h52 | Codex, GPT-5 | Implémenter R14 : doubler les seuils pour une arrivée en haute saison | Gardée et comprise | Vérification de la saison de la nuit d’arrivée uniquement | 14 juillet à 13 jours : 30 % ; 15 juillet à 13 jours : 70 % | `00849fd` |

## Bilan personnel

1. Une erreur d’intégration de R2 a été repérée : la disponibilité utilisait des variables qui n’étaient pas encore définies dans `/devis`. J’ai vérifié le code et corrigé son emplacement et ses paramètres.
2. J’ai compris que les périodes d’un séjour sont `[arrivée, départ[` : le jour du départ n’est pas une nuit et une arrivée le jour d’un départ est donc possible.
3. Je sais maintenant expliquer R3 : deux enfants de moins de 12 ans occupent une place, donc la capacité utilisée est `adultes + plafond(enfants / 2)`.
4. Je sais expliquer R6 et R7 : R6 calcule le prix de chaque nuit, tandis que R7 impose une durée minimale selon les nuits du séjour.

## Déclaration

- [x] Ce journal est complet pour tous mes usages actuels de l’IA ; je le mettrai à jour si d’autres échanges influencent le projet.
- [x] Je peux expliquer les parties du code réalisées avec l’aide de l’IA.
