# Modèle de données

```mermaid
erDiagram
    APP_USER ||--o{ VEHICLE : "possède"
    APP_USER ||--o{ TRIP : "conduit"
    VEHICLE ||--o{ TRIP : "sert à"
    TRIP ||--o{ TRIP_STOP : "passe par"
    TRIP ||--o{ TRIP_LEG : "se découpe en"
    CITY ||--o{ TRIP_STOP : "est desservie par"
    TRIP ||--o{ BOOKING : "reçoit"
    APP_USER ||--o{ BOOKING : "réserve"
    TRIP_STOP ||--o{ BOOKING : "montée"
    TRIP_STOP ||--o{ BOOKING : "descente"
    BOOKING ||--o{ REVIEW : "donne lieu à"
    APP_USER ||--o{ REVIEW : "écrit"
    APP_USER ||--o{ REVIEW : "reçoit"

    APP_USER {
        string email UK
        string first_name
        string last_name
        json roles
    }
    VEHICLE {
        string plate_number UK
        int seats
    }
    CITY {
        string name UK
        float latitude
        float longitude
    }
    TRIP {
        int seats_offered
        string status
    }
    TRIP_STOP {
        int position
        datetime scheduled_at
    }
    TRIP_LEG {
        int position
        int price_cents
        int seats_offered
        int seats_taken
    }
    BOOKING {
        int seats
        int unit_price_cents
        string status
        datetime cancelled_at
        string cancelled_by
        int refund_cents
    }
    REVIEW {
        int rating
        text comment
    }
```

## Les choix principaux

- **Un compte unique** (`app_user`) : la même personne peut conduire et voyager.
- **Arrêts et tronçons** : un trajet de N arrêts a N − 1 tronçons. Le tronçon `n` relie l'arrêt `n` à l'arrêt `n + 1`.
- **Places comptées par tronçon** (`seats_taken` / `seats_offered`), avec une contrainte `CHECK` en base. Une place libérée à une étape peut ainsi être revendue.
- **Réservation d'un arrêt à un autre** : elle occupe tous les tronçons entre les deux.
- **Prix figé** : `unit_price_cents` est copié au moment de la réservation. Les montants sont des entiers en centimes.
- **Avis** : un seul par réservation et par auteur (contrainte unique).

## Garanties

| Règle | Où elle est appliquée |
|---|---|
| Véhicule du conducteur, capacité respectée | Constructeur de `Trip` |
| Horaires croissants, ville unique par trajet | `Trip::addStop()` et index unique |
| Réservation dans le bon sens, pas par le conducteur | Constructeur de `Booking` |
| Avis après un trajet effectué, entre les deux participants | Constructeur de `Review` |
| Jamais plus de places prises qu'offertes | Contrainte `CHECK` sur `trip_leg` |
| Réservations simultanées | `BookingService` : verrou et mise à jour conditionnelle |
| Remboursements et délais d'annulation | `Booking::cancel()` |
| Places libérées une seule fois | `CancellationService` : même verrou que la réservation |
