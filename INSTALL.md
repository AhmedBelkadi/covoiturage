# Installation

## Prérequis

- Docker avec Docker Compose v2 (`docker compose version`), ou Docker Desktop.
- Git.
- Une connexion internet au premier lancement.
- Les ports `8080` (application) et `3307` (MySQL) libres.

PHP, Composer, Apache et MySQL sont dans les conteneurs : rien d'autre à installer.

## Installer et lancer

```bash
git clone https://github.com/AhmedBelkadi/covoiturage.git
cd covoiturage
docker compose up -d --build --wait
```

Puis ouvrir <http://localhost:8080>.

La première construction prend quelques minutes. À chaque démarrage, l'application :

1. attend que MySQL réponde ;
2. applique les migrations ;
3. charge les données de démonstration **si la base est vide** (sinon rien n'est modifié).

## Comptes de démonstration

Mot de passe commun : `demo1234`. Il ne sert qu'à cette installation locale.

| Adresse | Rôle |
|---|---|
| `admin@covoiturage.test` | Administration (`/admin`) |
| `karim@covoiturage.test` | Conducteur |
| `salma@covoiturage.test` | Conductrice |
| `hicham@covoiturage.test` | Conducteur |
| `amina@covoiturage.test` | Passagère |
| `youssef@covoiturage.test` | Passager |
| `fatima@covoiturage.test` | Passagère |
| `omar@covoiturage.test` | Passager |
| `nadia@covoiturage.test` | Passagère |

## Parcours de démonstration

Les dates des trajets sont calculées à partir du jour du chargement.

1. Sans connexion : rechercher Agadir → Marrakech à la date de demain.
2. Avec `omar` : réserver une place sur ce trajet, puis l'annuler depuis « Mes réservations ».
3. Rechercher Marrakech → Essaouira dans trois jours : le trajet apparaît « Complet ».
4. Avec `hicham` : dans « Espace conducteur », confirmer comme effectué le trajet d'hier (Agadir → Tiznit), puis noter la passagère.
5. Avec `karim` : « Espace conducteur » → « Publier un trajet », remplir les villes et les horaires, cliquer « Proposer un prix », puis publier ; la carte apparaît sur la page du trajet.
6. Avec `admin` : ouvrir `/admin`.

## Commandes utiles

| Besoin | Commande |
|---|---|
| Voir les journaux | `docker compose logs -f app` |
| Arrêter (les données restent) | `docker compose down` |
| Repartir d'une base neuve (efface les données) | `docker compose down -v` puis `docker compose up -d --build --wait` |
| Appliquer une nouvelle version du code | `git pull` puis `docker compose up -d --build --wait` |

## Lancer les tests

L'installation doit être démarrée. Les tests utilisent une base séparée, `covoiturage_test`, et n'appellent aucun service externe.

```bash
docker compose exec -e APP_ENV=test -e OSM_ENABLED=1 app sh -c 'php bin/console doctrine:database:create --if-not-exists && php bin/console doctrine:migrations:migrate -n && php bin/phpunit'
```

## Réglages

Les variables se placent devant la commande, par exemple `APP_PORT=8081 docker compose up -d --build --wait`
(PowerShell : `$env:APP_PORT="8081"` puis la commande).

| Variable | Défaut | Effet |
|---|---|---|
| `APP_PORT` | `8080` | Port de l'application |
| `DB_PORT` | `3307` | Port de MySQL sur la machine |
| `LOAD_DEMO_DATA` | `1` | `0` : base laissée vide |
| `OSM_ENABLED` | `1` | `0` : sans carte, prix suggéré ni ajout de ville |

La carte, le prix suggéré et l'ajout de ville utilisent les services publics d'OpenStreetMap
(voir `.env` pour les adresses et les conditions d'utilisation).

## Développement avec PHP sur la machine (facultatif)

Prérequis : PHP 8.4 avec `intl`, `pdo_mysql`, `mbstring` et `xml`, et Composer 2.

```bash
docker compose up -d --wait database
echo "APP_SECRET=$(php -r 'echo bin2hex(random_bytes(16));')" >> .env.local
composer install
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n    # efface puis recharge les données
php -S 127.0.0.1:8000 -t public
```

Tests :

```bash
php bin/console doctrine:database:create --if-not-exists --env=test
php bin/console doctrine:migrations:migrate -n --env=test
php bin/phpunit
```

Si `DB_PORT` est modifié, adapter `DATABASE_URL` dans `.env.local`.

## Dépannage

| Problème | Solution |
|---|---|
| `port is already allocated` | Choisir un autre port avec `APP_PORT` ou `DB_PORT` |
| `mounts denied … is not shared from the host` (Docker Desktop) | Placer le dossier du projet dans votre dossier personnel (par exemple `~/covoiturage`), pas dans `/tmp`, ou l'ajouter dans Docker Desktop → Resources → File Sharing |
| `permission denied` sur le socket Docker (Linux) | `sudo usermod -aG docker $USER`, puis se reconnecter |
| La construction échoue en téléchargeant un paquet | Vérifier la connexion ou le proxy, puis relancer la commande |
| Le conteneur `app` s'arrête ou n'est pas « healthy » | Lire `docker compose logs app` |
| Les trajets de démonstration sont passés | Repartir d'une base neuve (voir « Commandes utiles ») |
| Tests : `Access denied` sur `covoiturage_test` | La base date d'avant `docker/mysql/init.sql` : repartir d'une base neuve |
| Carte ou prix indisponible | Les services publics peuvent être injoignables ; le reste de l'application fonctionne |
