# Journal de bord individuel

**Nom et prénom :** DUPONT Houssena
**Numéro étudiant :** ETU4179
**Binôme avec :**  RAKOTOMANGA Mialy Steeven(ETU4112)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 13h00 | 1 | Contrôle de disponibilité (R2) après validations R1/R3/R4 | `b937746` | Ylang 14-16 jan occupé ; 16-18 jan libre ; Vanille fermeture OK | Chevauchement et bornes de fermeture validés |
| 2 | 18/12 13h15 | 1 | Correction : disponibilité vérifiée après les validations R1/R3/R4 (R2) | `b937746` | Les refus s'affichent dans le bon ordre : dates, passé, départ, durée, adulte, capacité, puis disponibilité | La disponibilité n'est plus appelée deux fois |
| 3 | 18/12 14h00 | 2 | Calcul du devis : remise longue durée (R8), fidélité (R9), non-cumul (R10), taxe (R11), acompte (R12) | `47623a5` | Exemples A, B, C, D, D2, E, F, G : tous OK | Remise 15% à partir de 14 nuits, fidélité 5/8% sauf haute saison, non-cumul |
| 4 | 18/12 14h15 | 2 | Remise fidélité (R9) : 5% (2-4 séjours), 8% (5+), 0% haute saison | `a9d745a` | faly@exemple.mg 2 séjours → 5% ; rakoto@exemple.mg 3 séjours → 5% ; faly haute saison → 0% | Implémentée dans Devis::remiseFidelite |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | Dates, capacité et durée bien séparées ; la capacité utilise intdiv($enfants+1, 2) pour l'arrondi supérieur | |
| 2 | `b529885` | Saisons, week-end, séjour minimal bien implémentés dans Tarification ; borne Noël 24 déc-1er jan inclusive respectée | `47623a5` |
| 3 | `47623a5` | Tarification, Devis et route /devis complets ; R8-R12 validés | `47623a5` |
| 3 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `b937746` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
