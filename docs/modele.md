# TripMate Data Model

## Conceptual Model / ERD

![TripMate entity-relationship diagram](erd.png)

### Cardinalities

- A user organizes **0,N** excursions. An excursion is organized by **1,1** user. *(RG1)*
- An excursion covers **1,N** destinations. A destination appears in **0,N** excursions. *(RG2)*
- A user makes **0,N** reservations. An excursion receives **0,N** reservations. *(RG3)*
- A reservation belongs to **1,1** member and **1,1** excursion.

The **Many-to-Many** relationship between excursion and destination is represented by the associative entity `EXCURSION_DESTINATION`.

## Relational Model

```
users (
  id PK,
  display_name,
  email UK,
  password_hash,
  role,
  registered_at
)

destinations (
  id PK,
  name UK,
  country,
  description
)

excursions (
  id PK,
  title,
  description,
  starts_at,
  meeting_point,
  capacity,
  price,
  difficulty,
  organizer_id FK → users.id,
  image_path
)

excursion_destinations (
  excursion_id FK → excursions.id,
  destination_id FK → destinations.id,
  PK (excursion_id, destination_id)
)

reservations (
  id PK,
  user_id FK → users.id,
  excursion_id FK → excursions.id,
  reserved_at,
  participants,
  status
)
```

The `excursion_destinations` table is essential: a single foreign key inside `excursions` could only store one destination.

## RG13 Choice

Deleting a user **cascade-deletes** the excursions they organize. An excursion cannot exist without an organizer (RG1). Reservations and destination links for those excursions are removed too (RG12). The destinations themselves remain in the database.

Reservations made by that user on other people's excursions are also deleted along with their account.
