# Journal des décisions

## 30/11/2026 — Démarrage

### Sujet retenu : n°3, covoiturage régional
- Le niveau 4 (Nominatim et OSRM) ne demande ni clé d'API ni compte cloud : le projet se teste directement.
- La règle centrale (places disponibles par tronçon, sans surréservation) est bien délimitée et se prouve par des tests.

### Environnement
- Symfony 7.4 (version imposée, contrainte `7.4.*`), PHP 8.4.
- MySQL 8.4 lancé avec Docker Compose, sur le port local 3307 pour éviter un conflit avec un éventuel MySQL local.
- Les mots de passe de `compose.yaml` et `.env` ne servent qu'au développement local. La valeur d'`APP_SECRET` reste dans un fichier ignoré par Git.

### Incidents
- Horodatage : le premier commit (`0190a3b`) indique 23:50 (+01:00) alors qu'il a été fait vers 21:50, heure du Maroc (UTC+0). L'horloge de ma machine était mal réglée. Corrigé avant le commit suivant (mise à jour de `tzdata`, synchronisation NTP). L'historique n'a pas été réécrit.
- Permissions : `bin/console` et `bin/phpunit` n'avaient pas le droit d'exécution, probablement à cause du disque secondaire où le projet a été créé. Projet déplacé dans le dossier personnel et droits rétablis (`4f91c96`).

## 30/11/2026 — Modèle de données (partie 1)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Un seul type de compte (`User`) : on est conducteur dès qu'on a un véhicule | Une même personne peut être conducteur et passager | Deux comptes ou deux entités séparées : doublons et changement de compte |
| Les villes sont une table, avec latitude et longitude | Recherche fiable (pas de fautes de saisie) et aucun appel à Nominatim pour les données de démonstration | Ville saisie en texte libre |
| Un véhicule appartient à un utilisateur ; `seats` compte les places passagers (1 à 8) | Un conducteur peut avoir plusieurs véhicules | Véhicule intégré au profil |
