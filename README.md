# Covoiturage régional

Application web de covoiturage entre les villes du Maroc, réalisée pour le **PFE Challenge d'Education Media Company, sujet 3**.
Les conducteurs publient un trajet avec ses étapes, ses horaires, ses places et un prix par tronçon. Les passagers réservent tout le trajet ou seulement une portion, et paient seulement les tronçons qu'ils font. Le paiement est simulé.

Symfony 7.4, PHP 8.4, MySQL 8.4, Doctrine ORM et migrations, Twig, Stimulus/Turbo, Docker Compose.

## Niveaux atteints

Les cinq niveaux sont réalisés.

| Niveau | Contenu | Où le voir |
|---|---|---|
| 1. Modéliser | Utilisateurs, véhicules, villes, trajets avec arrêts et tronçons, réservations, avis ; migrations ; données de démonstration ; back-office | [`docs/MODELE.md`](docs/MODELE.md), `migrations/`, `src/DataFixtures/`, `/admin` |
| 2. Règles | Places comptées par tronçon, aucune surréservation même à 8 réservations simultanées, annulations avec remboursement, avis, tests | `src/Entity/`, `src/Service/`, `tests/` |
| 3. Produit | Inscription et connexion, recherche, réservation, « Mes réservations », espace conducteur, profils publics, avis | `src/Controller/`, `templates/` |
| 4. API externe | Carte du trajet, distance par la route et prix suggéré avec OpenStreetMap (Nominatim, OSRM) | `src/Geo/`, `src/Pricing/` |
| 5. Livrer | Une commande installe et lance PHP, le serveur web et MySQL ; migrations et données de démonstration automatiques | [`INSTALL.md`](INSTALL.md), `Dockerfile`, `compose.yaml` |

## Ce qui fonctionne

- **Publier un trajet** : un départ, jusqu'à trois étapes, une arrivée, les horaires, les places et le prix de chaque tronçon. Le prix est suggéré d'après la distance par la route et reste modifiable.
- **Chercher** par ville de départ, ville d'arrivée et date. Les villes étapes comptent : un trajet Agadir → Casablanca est proposé à qui part de Marrakech.
- **Réserver une portion** : la réservation occupe seulement les tronçons parcourus. Une place prise jusqu'à Marrakech reste libre pour la suite du trajet.
- **Jamais de surréservation** : mise à jour conditionnelle sous verrou, contrainte `CHECK` en base, et un test avec 8 processus PHP simultanés sur la dernière place.
- **Annuler** : le passager est remboursé à 100 % jusqu'à 24 h avant le départ, à 50 % jusqu'à 2 h avant, puis plus du tout. Si le conducteur annule, chaque passager est remboursé en totalité. Le montant est affiché avant la confirmation.
- **Avis** : après un trajet effectué, le passager note le conducteur et le conducteur note chaque passager, une fois par réservation. Les profils publics séparent la note de conducteur et la note de passager.
- **Back-office** (EasyAdmin, réservé à l'administrateur) : consultation des comptes, des trajets et des réservations, qui ne se modifient pas à la main pour ne pas fausser les places ; suppression des avis.
- **Carte** du trajet avec ses étapes. Si OpenStreetMap ne répond pas, l'application reste utilisable : lignes droites sur la carte et prix saisis à la main.

## Ce qui reste à faire

Les limites connues sont détaillées dans [`docs/DECISIONS.md`](docs/DECISIONS.md). Les principales :

- Un trajet que personne ne confirme comme effectué reste « publié » et n'ouvre pas les avis. Une tâche planifiée pourrait le clore automatiquement.
- Pour ajouter des places sur une portion déjà réservée, il faut annuler puis réserver à nouveau.
- Rien n'empêche un conducteur de publier deux trajets aux mêmes heures.
- La recherche porte seulement sur le départ, l'arrivée et la date : ni filtre de prix, ni pagination.
- Aucune notification par e-mail.
- Les services publics d'OpenStreetMap n'offrent aucune garantie ; le tarif de 0,35 DH/km est une hypothèse à ajuster.
- L'installation est pensée pour l'évaluation : pas de HTTPS, mots de passe de démonstration, dépendances de développement présentes.

## Lancer le projet

Prérequis : Docker avec Docker Compose v2, Git, et les ports 8080 et 3307 libres.

```bash
git clone https://github.com/AhmedBelkadi/covoiturage.git
cd covoiturage
docker compose up -d --build --wait
```

Puis ouvrir <http://localhost:8080>. Les comptes de démonstration (mot de passe commun `demo1234`, valable seulement pour cette installation locale), un parcours de démonstration, les réglages et le dépannage sont dans [`INSTALL.md`](INSTALL.md).

## Tests

98 tests, 508 assertions : règles du domaine sans base, services avec MySQL (dont les réservations simultanées), écrans de l'application, et services OpenStreetMap remplacés par un faux client (aucune requête vers les serveurs publics). La commande pour les lancer est dans [`INSTALL.md`](INSTALL.md).

## Documentation

- [`docs/MODELE.md`](docs/MODELE.md) : le modèle de données et les garanties.
- [`docs/DECISIONS.md`](docs/DECISIONS.md) : le journal daté des décisions, des questions à trancher et des limites.
- [`INSTALL.md`](INSTALL.md) : installation, comptes de démonstration, dépannage.
- `.env.example` : les variables nécessaires, sans secret.

## Organisation du code

| Dossier | Rôle |
|---|---|
| `src/Entity/` | Le domaine et ses règles (`Trip`, `Booking`, `Review`…) |
| `src/Service/` | Réservation, annulation, publication, fin de trajet (transactions et verrous) |
| `src/Geo/`, `src/Pricing/` | Client OpenStreetMap espacé et mis en cache, prix suggéré |
| `src/Controller/`, `templates/`, `assets/` | Écrans et feuille de style |
| `tests/` | Tests unitaires, d'intégration et fonctionnels |

## Outils et IA

Ce projet a été construit avec l'aide d'un assistant IA (Claude, d'Anthropic), étape par étape : les commandes et les tests ont été lancés sur ma machine à chaque étape. Tous les commits ne portent pas de marqueur d'IA. La note conceptuelle et l'archive de traces jointes au rendu décrivent cet usage.
