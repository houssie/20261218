# TODO — Personne A

## Répartition

Je suis responsable de :

- Niveau 1 : validation des demandes — R1, R3, R4
- Niveau 2 : saisons, week-end et durée minimale — R5, R6, R7
- Niveau 3 : annulation — R13, R14

La disponibilité R2 et la réservation sécurisée R9/R15 sont réalisées par la personne B.

---

# Niveau 1 — Validation

## Préparation

- [ ] Lire `src/Dates.php`
- [ ] Lire `src/Base.php`
- [ ] Lire `public/index.php`
- [ ] Lire `app/views/accueil.php`
- [ ] Lire `schema.sql`
- [ ] Comprendre les champs envoyés par le formulaire
- [ ] Compléter dans `NOTES.md` le tableau des chevauchements
- [ ] Répondre à la question 1 dans `NOTES.md`

## R1 — Validation des dates

- [x] Vérifier le format exact `AAAA-MM-JJ`
- [x] Vérifier que la date existe réellement
- [x] Refuser le 30 février ou toute autre date impossible
- [x] Refuser une arrivée avant la date du jour
- [x] Autoriser une arrivée le jour même
- [x] Vérifier que le départ est strictement après l’arrivée
- [ ] Retourner des messages d’erreur clairs

## R3 — Capacité

- [ ] Vérifier qu’adultes et enfants sont des nombres valides
- [ ] Vérifier qu’il n’y a pas de valeur négative
- [ ] Calculer la capacité occupée : `adultes + plafond(enfants / 2)`
- [ ] Comparer cette valeur avec la capacité du bungalow
- [ ] Afficher un refus si la capacité est dépassée

## R4 — Durée et adultes

- [ ] Refuser une demande sans adulte
- [ ] Calculer le nombre de nuits
- [ ] Refuser un séjour de plus de 30 nuits
- [ ] Regrouper les erreurs de durée, d’adulte et de capacité si nécessaire

## Route `/devis`

- [ ] Ajouter la route `POST /devis`
- [ ] Récupérer les données du formulaire
- [ ] Appeler la classe de validation
- [ ] Ne pas calculer la disponibilité si les dates sont invalides
- [ ] Transmettre les erreurs à la vue
- [ ] Afficher « demande acceptable » si le niveau 1 est validé

## Tests niveau 1

- [ ] Arrivée dans le passé
- [ ] Date invalide
- [ ] Départ égal à l’arrivée
- [ ] Départ avant l’arrivée
- [ ] Plus de 30 nuits
- [ ] Aucun adulte
- [ ] Capacité dépassée
- [ ] Deux enfants comptés comme une place
- [ ] Demande valide

---

# Niveau 2 — Tarification

## Préparation

- [ ] Se mettre d’accord avec la personne B sur les noms des méthodes
- [ ] Définir la structure du résultat du devis
- [ ] Prévoir le détail de chaque nuit
- [ ] Utiliser uniquement des entiers, jamais de nombres flottants

## R5 — Saisons

- [ ] Identifier la saison à partir d’une date
- [ ] Haute saison : coefficient 150 %
  - [ ] Du 15 juillet au 15 septembre
  - [ ] Du 15 décembre au 5 janvier
- [ ] Moyenne saison : coefficient 120 %
  - [ ] Du 1er mai au 14 juillet
  - [ ] Du 16 septembre au 30 novembre
- [ ] Basse saison : coefficient 100 %
- [ ] Gérer les périodes qui traversent le changement d’année

## R6 — Week-end

- [ ] Détecter les vendredis
- [ ] Détecter les samedis
- [ ] Appliquer le coefficient week-end de 120 %
- [ ] Multiplier les coefficients saison et week-end
- [ ] Arrondir au ariary près, avec 0,5 vers le haut
- [ ] Calculer le prix de chaque nuit séparément

Formule :

    prix = base × coefficient_saison × coefficient_weekend / 10000

## R7 — Durée minimale

- [ ] Détecter une nuit entre le 24 décembre et le 1er janvier inclus
- [ ] Imposer au moins 5 nuits dans ce cas
- [ ] Sinon, détecter une nuit de haute saison
- [ ] Imposer au moins 3 nuits dans ce cas
- [ ] Sinon, imposer au moins 1 nuit
- [ ] Afficher un refus clair si la durée est insuffisante
- [ ] Vérifier cette règle seulement après la validation du niveau 1

## Tests niveau 2

- [ ] Nuit basse saison
- [ ] Nuit moyenne saison
- [ ] Nuit haute saison
- [ ] Nuit un vendredi
- [ ] Nuit un samedi
- [ ] Séjour traversant plusieurs saisons
- [ ] Séjour de Noël nécessitant 5 nuits
- [ ] Séjour en haute saison nécessitant 3 nuits
- [ ] Séjour normal d’une nuit accepté
- [ ] Vérifier les montants des exemples A à H du sujet

## Coordination avec la personne B

- [ ] Lui fournir le prix des nuits calculé par ma partie
- [ ] Convenir du nom de la méthode retournant les prix
- [ ] Vérifier que sa remise, sa taxe et son acompte utilisent les bons montants
- [ ] Relire son code avant de passer au niveau 3

---

# Niveau 3 — Annulation

## Préparation

- [ ] Lire la structure de la table `reservation`
- [ ] Préparer dans `NOTES.md` la table de décision des pénalités
- [ ] Comprendre les statuts `CONFIRMEE` et `ANNULEE`
- [ ] Vérifier les colonnes prévues pour la pénalité, le remboursement et la date d’annulation

## Refus d’annulation

- [ ] Refuser une réservation inexistante
- [ ] Refuser une réservation déjà annulée
- [ ] Refuser une annulation à la date du départ
- [ ] Refuser une annulation après le départ

## R13 — Calcul de la pénalité

- [ ] Calculer le nombre de jours entre la date d’annulation et l’arrivée
- [ ] 14 jours ou plus : pénalité de 0 %
- [ ] De 7 à 13 jours : pénalité de 30 %
- [ ] De 2 à 6 jours : pénalité de 70 %
- [ ] 0 ou 1 jour : pénalité de 100 %
- [ ] Une date dépassée donne également 100 %
- [ ] Calculer la pénalité sur le net
- [ ] Arrondir au ariary près
- [ ] Calculer `remboursement = max(0, montant_verse - pénalité)`
- [ ] Calculer `reste dû = max(0, pénalité - montant_verse)`

## R14 — Haute saison

- [ ] Vérifier uniquement la saison de la nuit d’arrivée
- [ ] Si elle est en haute saison, doubler les seuils
- [ ] 28 jours ou plus : pénalité de 0 %
- [ ] De 14 à 27 jours : pénalité de 30 %
- [ ] De 4 à 13 jours : pénalité de 70 %
- [ ] De 0 à 3 jours : pénalité de 100 %
- [ ] Ne pas tenir compte des autres nuits du séjour

## Route `/annuler/@id`

- [ ] Ajouter la route `POST /annuler/@id`
- [ ] Récupérer la date d’annulation simulée
- [ ] Charger la réservation
- [ ] Vérifier les refus
- [ ] Calculer la pénalité
- [ ] Calculer le remboursement et le reste dû
- [ ] Modifier le statut en `ANNULEE`
- [ ] Enregistrer la date d’annulation
- [ ] Enregistrer les montants calculés
- [ ] Ne jamais supprimer la ligne SQL
- [ ] Afficher un message de confirmation

## Tests niveau 3

- [ ] Annulation 14 jours avant
- [ ] Annulation 7 jours avant
- [ ] Annulation 5 jours avant
- [ ] Annulation le jour du départ
- [ ] Annulation après le départ
- [ ] Annulation déjà effectuée
- [ ] Réservation inconnue
- [ ] Annulation d’une réservation haute saison
- [ ] Vérifier le remboursement
- [ ] Vérifier le reste dû
- [ ] Vérifier qu’une réservation annulée ne bloque plus le bungalow

---

# Documentation

## `NOTES.md`

- [ ] Décrire ma répartition dans le binôme
- [ ] Décrire les classes créées
- [ ] Décrire les méthodes importantes
- [ ] Ajouter au moins 5 cas limites
- [ ] Répondre aux questions 1 à 7
- [ ] Ajouter la table de décision de l’annulation
- [ ] Décrire un bogue rencontré et sa correction

## Journal

- [ ] Copier le modèle du journal
- [ ] Ajouter mes tâches
- [ ] Ajouter la date et l’heure
- [ ] Ajouter le hash de chaque commit
- [ ] Ajouter les tests effectués
- [ ] Ajouter les relectures du code de la personne B
- [ ] Compléter le journal IA si j’utilise un assistant

---

# Git

- [ ] Faire au moins un commit par tâche
- [ ] Utiliser des messages en français
- [ ] Créer le tag `niveau-1`
- [ ] Créer le tag `niveau-2`
- [ ] Créer le tag `niveau-3`
- [ ] Vérifier que tous les commits sont poussés
