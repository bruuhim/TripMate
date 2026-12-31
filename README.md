# TripMate

PHP (framework-free) and PostgreSQL web application to publish, search, and book excursions.

Simple architecture: PHP pages, dynamic CRUD functions, session-based authentication, Docker Compose.

**Interactive guide for learners**: open [`docs/guide.html`](docs/guide.html) in a browser, or [http://localhost:8080/docs/guide.html](http://localhost:8080/docs/guide.html) when the project is running.

## Running the Project

Prerequisite: Docker Desktop.

```bash
cp .env.example .env
```

Then fill in local credentials in `.env` (the `.env` file is not version-controlled). Then:

```bash
docker compose up --build
```

- Application: [http://localhost:8080](http://localhost:8080)
- pgAdmin: [http://localhost:8081](http://localhost:8081)

If an older database already exists, recreate the volume to re-run `database/sql/init.sql`:

```bash
docker compose down -v
docker compose up --build
```

### Test Accounts

Shared password: `TripMate2026!`

| Role | Email |
| --- | --- |
| Administrator | `nora@tripmate.test` |
| Member | `salma@tripmate.test` |
| Member with no excursions | `hana@tripmate.test` |

Passwords are stored only as hashes. Database credentials come from `.env`.

## Architecture

```
browser
  → PHP page (public/, pages/, auth/)
    → validation + access control
      → CRUD / prepared queries
        → PostgreSQL
      ← data
    ← escaped HTML
  ← response
```

- `database/connection.php`: PDO connection using environment variables
- `database/crud.php`: simple `select`, `findById`, `create`, `update`, `delete` with an allowlist of table names
- `database/queries.php`: business-logic joins (excursions, reservations, statistics)
- `database/auth.php`: queries on user accounts
- `includes/helpers.php`: session, flash messages, access control, formatting, images
- `includes/header.php` and `includes/footer.php`: shared HTML header and footer, included on every page
- `includes/validation.php`: form validation rules, shared across the whole application
- `auth/`: registration, login, logout
- `public/`: visitor-facing pages
- `pages/member/`: excursions, reservations, profile
- `public/images/excursions/`: excursion photos; the database stores only the file path
- `pages/admin/`: destinations

The conceptual and relational schema is in [`docs/modele.md`](docs/modele.md). The 14 business questions are in [`database/sql/questions.sql`](database/sql/questions.sql).

## Reservation Flow

Example: a member books "Marrakech Medina" for 2 people.

```mermaid
sequenceDiagram
    participant U as Browser
    participant P as public/excursion.php
    participant R as pages/member/reserve.php
    participant V as validation.php
    participant Q as queries.php
    participant DB as PostgreSQL

    U->>P: GET excursion details
    P->>DB: SELECT excursion, remaining seats
    DB-->>P: details + capacity
    P-->>U: form (participants)
    U->>R: POST participants
    R->>R: member session required
    R->>V: participants > 0
    R->>Q: createReservation()
    Q->>DB: BEGIN + SELECT excursion FOR UPDATE
    Q->>DB: check organizer, duplicate, seats
    Q->>DB: INSERT confirmed reservation
    DB-->>Q: capacity / RG7 trigger
    Q->>DB: COMMIT
    R-->>U: redirect + confirmation message
```

1. The visitor opens the excursion detail page. If they are not logged in, booking is refused (RG6).
2. The form submits the number of participants.
3. PHP checks the session, then validates the field format.
4. A transaction locks the excursion row (`FOR UPDATE`) so two simultaneous reservations cannot exceed capacity.
5. PostgreSQL re-checks RG5 and RG7 via the `reservation_business_rules` trigger.
6. On success, the reservation is saved and a message is displayed. On error, the member returns to the excursion page with the issue explained.

## Data Protection

- No database credentials are hardcoded in the source code: everything comes from `.env`.
- Passwords are hashed with `password_hash()` and verified with `password_verify()`. Nobody, including the administrator, can read them back (RG11).
- All SQL queries use prepared statements. Table names in dynamic CRUD go through an allowlist, and column names are always hardcoded.
- All displayed data is escaped with `escapeHtml()`, which calls `htmlspecialchars()`.
- Member and admin pages enforce server-side session checks. Changing an ID in the URL cannot edit another user's excursion or reservation: `UPDATE` / `DELETE` queries also filter by `organizer_id` or `user_id`.
- Rules for capacity, future dates, unique emails, and required destinations are also enforced inside PostgreSQL.

## Design Choices

### RG13 — Deleting a User Who Organizes Excursions

If an account is deleted, its excursions are deleted as well (`ON DELETE CASCADE`). RG1 requires every excursion to have an organizer, so outings cannot be left orphaned. Deleting an excursion cascades to its reservations and destination links (RG12). The destinations themselves remain in the catalog.

Reservations made by that member on other organizers' excursions are also removed with their account.

### Other Choices

- A reservation is **confirmed** immediately if it fits within capacity, keeping remaining-seat tracking simple.
- A **cancelled** reservation frees up its seats and allows a new reservation later (RG4 only applies to active reservations).
- An administrator can also organize and book excursions: the admin role only adds destination management.
- A destination still linked to an excursion cannot be deleted, so RG2 is never broken.

## Debugging Log

### 1. Registered Counts Were Doubled on Certain Pages

- **What I saw:** "Toubkal Summit Trek" displayed 12 registered participants for 6 seats, even though the database only had 6.
- **Cause:** the query joined both destinations and reservations at the same time. An excursion linked to two destinations multiplied each reservation row inside `SUM`.
- **Fix:** participants and destinations are computed in two separate subqueries, so their rows no longer multiply each other.

### 2. An Excursion Briefly Had No Destination During Update

- **What I saw:** editing an excursion could fail with a PostgreSQL error like `must have at least one destination`.
- **Cause:** the deferred trigger requires at least one destination. Outside a transaction, the `DELETE` of old links was committed immediately, before the new `INSERT` statements.
- **Fix:** creation and update are wrapped in a transaction by `saveExcursion()` (`beginTransaction` / `commit`), so the trigger runs only at `COMMIT`.

### 3. Average Price by Country Could Be Skewed

- **What I saw:** an excursion linked to Marrakech and Imlil, two cities in Morocco, risked being counted twice in the average.
- **Cause:** `AVG(e.price)` ran after the destination–excursion join without deduplicating excursions per country.
- **Fix:** subquery `SELECT DISTINCT country, excursion, price` before `COUNT` and `AVG`.

## Planned Test Data

- Hana Mansouri does not organize any excursion.
- Dakhla is not linked to any excursion.
- "Night Under the Stars" has no reservations.
- One Essaouira reservation is cancelled.
- "Toubkal Summit Trek" is full.
- Marrakech is linked to at least 3 excursions.
