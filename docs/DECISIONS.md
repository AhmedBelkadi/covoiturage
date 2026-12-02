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

## 30/11/2026 — Modèle de données (partie 2 : trajets)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Un trajet a des arrêts ordonnés, et un tronçon entre deux arrêts consécutifs | Les places se comptent tronçon par tronçon | Un seul compteur par trajet : faux dès qu'un passager fait une portion |
| Les tronçons sont créés par `Trip::addStop()` | N arrêts donnent toujours N − 1 tronçons | Saisie séparée des tronçons : incohérences possibles |
| Prix par tronçon, en centimes (entier) | Pas d'erreur d'arrondi | Nombre à virgule ; prix unique pour tout le trajet |
| Contrainte `CHECK` sur `trip_leg` | La base refuse la surréservation même si le code a un bogue | Contrôle uniquement en PHP |
| Une ville apparaît une seule fois par trajet, avec des horaires strictement croissants | Recherche départ / arrivée sans ambiguïté | Aller-retour dans un même trajet |

### Questions à trancher

**Une place libérée à une étape intermédiaire peut-elle être revendue pour la suite du trajet ?**
Oui. Chaque tronçon a son propre compteur : un passager qui descend à Marrakech n'occupe aucune place entre Marrakech et Casablanca.

**Comment se calcule le prix d'une portion de trajet ?**
C'est la somme des prix des tronçons parcourus.

## 30/11/2026 — Modèle de données (partie 3 : réservations et avis)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Une réservation va d'un arrêt à un autre du même trajet | C'est ce que choisit le passager ; les tronçons occupés s'en déduisent | Une ligne par tronçon réservé : information répétée |
| Le prix unitaire est copié dans la réservation | Un changement de prix ne touche pas ce qui est déjà réservé | Recalculer le prix à chaque affichage |
| La disponibilité sera vérifiée par une mise à jour atomique en base | Seule méthode fiable quand deux personnes réservent en même temps | Lire puis écrire en PHP : surréservation possible |
| Les règles de réservation et d'avis sont dans les constructeurs | Un objet invalide ne peut pas exister, et les règles se testent sans base | Contrôles dans les contrôleurs |

### Questions à trancher

**Un passager peut-il réserver plusieurs places en une fois ?**
Oui, dans la limite des places libres sur chacun des tronçons parcourus.

**Qui note qui, et quand ?**
Le passager note le conducteur et le conducteur note le passager, une fois par réservation, après un trajet effectué. Une réservation annulée ne permet pas de noter.

## 30/11/2026 — Moteur de réservation (niveau 2)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Toute réservation passe par `BookingService`, dans une transaction | Places et réservation sont enregistrées ensemble, ou pas du tout | Mettre à jour les places depuis chaque contrôleur |
| Verrou sur la ligne du trajet (`SELECT … FOR UPDATE`) | Les réservations d'un même trajet passent une par une, et le statut est relu à jour | Faire confiance à l'état chargé en mémoire |
| Mise à jour conditionnelle des tronçons, puis contrôle du nombre de lignes modifiées | Un seul tronçon complet annule toute la réservation | Lire les places puis les écrire : surréservation possible |
| Aucune réservation après l'heure prévue à l'arrêt de montée | On ne réserve pas un départ passé | Fermer seulement quand le trajet est marqué terminé |
| Test avec 8 processus PHP simultanés sur la dernière place | Prouve le comportement avec de vraies connexions MySQL concurrentes | Test simulé dans un seul processus |

## 30/11/2026 — Annulations (niveau 2)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Passager : 100 % jusqu'à 24 h avant, 50 % jusqu'à 2 h avant, 0 % ensuite ; plus d'annulation après l'heure de départ | Laisse au conducteur le temps de retrouver un passager | Toujours ou jamais rembourser |
| Les délais partent de l'heure à l'arrêt de montée | C'est le départ réel du passager | Heure de départ du trajet |
| Conducteur : annulation possible avant le départ, tous les passagers remboursés à 100 % | Le passager n'y est pour rien | Remboursement partiel |
| Montant remboursé enregistré dans `refund_cents` (paiement simulé) | Trace de ce qui a été rendu | Le recalculer plus tard |
| Même verrou sur le trajet que pour la réservation, et réservation relue sous ce verrou | Les places ne peuvent pas être libérées deux fois | Se fier à l'état chargé avant |

### Questions à trancher

**Que se passe-t-il quand le conducteur modifie un horaire ou supprime une étape après des réservations ?**
Les arrêts et les horaires ne sont pas modifiables après publication. Pour changer son trajet, le conducteur l'annule (passagers remboursés à 100 %) puis en publie un nouveau. Une réservation ne change donc jamais à l'insu du passager.

## 30/11/2026 — Données de démonstration

| Décision | Raison | Alternative écartée |
|---|---|---|
| Dates relatives au jour du chargement | La démonstration contient toujours des trajets à venir et passés | Dates fixes, vite périmées |
| Réservations et annulations créées par les services de l'application | Les compteurs de places restent cohérents | Écrire `seats_taken` à la main |
| Coordonnées des villes écrites dans les données | Aucun appel à Nominatim au chargement | Géocoder à chaque installation |

## 01/12/2026 — Connexion et back-office

| Décision | Raison | Alternative écartée |
|---|---|---|
| EasyAdmin 5 (version 5.10.4 minimum, qui corrige des failles) | Back-office complet et maintenu, pour consacrer le temps aux règles métier | Écrire les écrans d'administration à la main |
| Trajets et réservations en lecture seule | Une modification directe contournerait le décompte des places et les remboursements | CRUD complet |
| Avis : suppression seulement | Modérer sans pouvoir réécrire la parole d'un utilisateur | Édition par l'administrateur |
| Comptes : ni création ni suppression dans le back-office | Le mot de passe appartient à son titulaire, et trajets et réservations référencent le compte | CRUD complet |
| Jeton CSRF de session pour les formulaires d'administration | Après la connexion, le jeton sans état attend notre JavaScript, absent de ces pages : les formulaires auraient été refusés | Désactiver la protection CSRF |

## 01/12/2026 — Inscription, recherche et réservation (niveau 3)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Inscription avec un seul formulaire, puis connexion automatique et retour à la page consultée | Réserver demande le moins d'étapes possible | Deux parcours séparés, conducteur et passager |
| Villes choisies dans une liste ; la date est celle du passage à la ville de départ | Recherche sans faute de saisie, y compris depuis une étape intermédiaire | Texte libre ; date du début du trajet |
| Les trajets complets restent affichés avec la mention « Complet » ; les trajets partis ou annulés sont masqués | Le passager voit que le trajet existe et que la place dépend de la portion | Tout masquer |
| Un passager n'a pas deux réservations confirmées qui se chevauchent sur un même trajet, contrôle fait sous le verrou | Un double clic ne réserve pas deux fois ; testé avec 4 processus simultanés | Désactiver le bouton en JavaScript : contournable |
| Deux portions séparées d'un même trajet restent réservables | Elles n'occupent pas les mêmes tronçons | Une seule réservation par trajet |
| Le montant remboursé est affiché avant la confirmation d'annulation | La règle est connue avant d'agir | L'apprendre après coup |
| Le véhicule public montre marque, modèle et couleur, sans immatriculation ; le conducteur est désigné par son prénom | Pas de donnée personnelle inutile sur une page ouverte à tous | Tout afficher |
| Annuler la réservation d'un autre répond « introuvable » (404) | Les identifiants ne révèlent rien | Réponse « accès refusé » (403) |

### Limite connue
Pour ajouter des places sur une portion déjà réservée, il faut annuler puis réserver à nouveau, avec le barème d'annulation en vigueur.

## 01/12/2026 — Espace conducteur, profils et avis (niveau 3)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Formulaire de publication à cinq lignes : départ, trois étapes facultatives, arrivée | Fonctionne sans JavaScript et couvre les trajets régionaux | Liste dynamique d'étapes, plus longue à fiabiliser |
| Le départ doit être dans le futur ; les autres règles du trajet restent dans l'entité `Trip` | Une seule source de vérité ; les données de démonstration peuvent créer des trajets passés | Dupliquer les règles dans le formulaire |
| Un conducteur ne voit et ne gère que ses trajets ; sinon « introuvable » (404) | Les passagers et leurs téléphones ne sont pas exposés | Réponse 403 |
| Après l'heure d'arrivée, le conducteur **ou un passager confirmé** déclare le trajet effectué | Un conducteur qui oublie, ou qui craint une mauvaise note, ne bloque pas les avis | Conducteur seul ; tâche planifiée (un composant de plus à installer) |
| Avis publiés immédiatement, non modifiables ; l'administrateur peut les supprimer | Simple et prévisible | Avis masqués jusqu'à ce que les deux aient noté |
| Profil public : prénom, notes séparées comme conducteur et comme passager, avis reçus | Choisir un conducteur sans exposer d'e-mail ni de téléphone | Une seule moyenne mélangeant les deux rôles |
| La note affichée à côté d'un conducteur ne compte que ses trajets au volant | Un bon passager n'est pas forcément un bon conducteur | Moyenne globale |

### Questions à trancher (complément)

**Qui note qui, et quand ?**
Une fois le trajet déclaré effectué : le passager note le conducteur depuis « Mes réservations », le conducteur note chaque passager depuis son trajet. Un seul avis par personne et par réservation (contrainte unique en base).

### Limites connues
- Un trajet que personne ne confirme reste « publié » et n'ouvre pas les avis.
- Rien n'empêche un conducteur de publier deux trajets aux mêmes heures.

## 01/12/2026 — Carte, distance routière et prix suggéré (niveau 4)

| Décision | Raison | Alternative écartée |
|---|---|---|
| OSRM et Nominatim sont appelés par le serveur, jamais par le navigateur | Un seul point de passage : requêtes espacées, application identifiée, cache commun | Appels en JavaScript : la limite d'une requête par seconde ne pourrait pas être garantie |
| Fichier verrou pour espacer les requêtes d'au moins une seconde | Vaut pour tous les processus PHP d'un serveur, sans composant de plus | Redis et composant RateLimiter |
| Réponses gardées 30 jours en cache ; un échec de routage 60 secondes | Ne pas reposer la même question, ne pas insister sur un service en panne | Aucun cache |
| Une seule requête de routage par trajet, avec toutes ses étapes | La distance de chaque tronçon arrive en un appel | Une requête par tronçon |
| Prix suggéré = distance routière × 0,35 DH, arrondi à 5 DH, minimum 5 DH, modifiable | Ordre de grandeur d'un partage de frais, cohérent avec les données de démonstration ; réglable (`PRICE_PER_KM_DH`) | Prix imposé |
| Le prix n'est demandé que sur un clic ; aucune saisie semi-automatique | La politique de Nominatim interdit l'autocomplétion | Suggestion à chaque frappe |
| Ajout d'une ville limité au Maroc et aux localités, lettres seulement | Aucune adresse ni donnée personnelle envoyée à un service tiers | Recherche d'adresse libre |
| `OSM_ENABLED=0` coupe tout ; service en panne : lignes droites sur la carte et prix saisis à la main | La politique exige un interrupteur ; l'application reste utilisable | Dépendance obligatoire |
| Dans les tests, les services sont remplacés par un faux client | Tests reproductibles, aucune requête vers les serveurs publics | Appeler les vrais services |

### Limites connues
- L'espacement des requêtes vaut pour un seul serveur.
- Les serveurs publics n'offrent aucune garantie : en production, héberger OSRM et Nominatim ou choisir un fournisseur.
- Le tarif de 0,35 DH/km est une hypothèse à ajuster avec de vrais conducteurs.


## 01/12/2026 — Installation (niveau 5)

| Décision | Raison | Alternative écartée |
|---|---|---|
| Un conteneur PHP 8.4 avec Apache et un conteneur MySQL 8.4 | Une seule commande, deux composants à comprendre | Nginx et PHP-FPM : un conteneur de plus, sans bénéfice ici |
| Migrations appliquées au démarrage ; données de démonstration chargées seulement si la base est vide | Aucune étape manuelle, et un redémarrage n'efface jamais rien | Recharger à chaque démarrage ; commandes à taper à la main |
| L'application tourne en environnement `prod` ; les dépendances de développement restent dans l'image | Comportement proche du réel ; données de démonstration et tests disponibles sans installer PHP | Image de production minimale : plus petite, mais sans données ni tests |
| Secret généré au démarrage du conteneur | Aucun secret dans le dépôt ni dans l'image | Secret écrit dans `compose.yaml` |
| Ports ouverts sur `127.0.0.1` uniquement | Les comptes de démonstration ont un mot de passe connu | Application accessible depuis le réseau |
| Fichiers verrou des appels OpenStreetMap placés dans le dossier de cache | Des tests lancés en `root` dans le conteneur ne créent plus de fichier fermé au serveur web | Corriger les droits à la main |

### Limites connues
- Installation pensée pour l'évaluation : pas de HTTPS, mots de passe MySQL de démonstration, dépendances de développement présentes.
- La première construction a besoin d'internet (images Docker, paquets PHP et JavaScript).

## 01/12/2026 — Interface

| Décision | Raison | Alternative écartée |
|---|---|---|
| Une feuille de style écrite pour le projet, sans framework CSS | Peu d'écrans : rien de plus à installer ni à apprendre | Bootstrap ou Tailwind |
| Chaque trajet est une carte blanche : heure, étapes, prix et places libres de la portion cherchée, conducteur, véhicule ; un tronçon complet est marqué « complet » | La réservation porte sur une portion : on voit tout de suite laquelle reste libre, et quelle voiture chercher | Tableau à colonnes (trop dense, sans place pour le véhicule) |
| L'accueil explique le service : une voiture devant la route qui relie Agadir, Marrakech et Casablanca, trois étapes pour réserver, les règles de remboursement, un appel aux conducteurs | Un visiteur comprend le site sans ouvrir d'autre page | Formulaire et liste seuls |
| Style inspiré d'un modèle de site de logistique : papier gris chaud, cartes blanches arrondies, boutons en pilule, vert citron tiré de la voiture, police DM Sans. Mise en page reprise, contenu écrit pour l'application | Un style choisi par son utilisateur plutôt que par le développeur ; une seule couleur forte | Vert forêt et citron, thème « signalisation » à bordures carrées et police à chasse fixe, noir et vert, blanc et corail |
| Police servie par l'application, avec sa licence (SIL OFL) | Aucun appel à un service externe, fonctionne sans Internet | Google Fonts en ligne |
| L'accueil montre les cinq prochains départs, chacun avec sa date | Un visiteur voit des trajets sans connaître les villes ni les dates | Formulaire de recherche seul |
| Dates écrites en toutes lettres (« mercredi 2 décembre 2026 ») | Le champ date suit la langue du navigateur et peut afficher mois puis jour | Format 02/12/2026 partout |
| Annulations en rouge, avec confirmation ; celle d'un trajet est placée en bas de page | Éviter un clic par erreur | Boutons identiques aux actions courantes |
| Un pied de page sur toutes les pages : liens vers les espaces passager et conducteur, règles d'annulation, code source, mention OpenStreetMap, avertissement « projet de démonstration, paiement simulé » et crédit de la photographie (voiture réelle, plaque effacée) | Un site sans pied de page paraît inachevé ; l'attribution OpenStreetMap et l'avertissement du projet y ont leur place | Bandeau sombre sans liens |
