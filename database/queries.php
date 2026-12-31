<?php
// ============================================================
// queries.php: business-logic queries, often across multiple tables.
// ============================================================

require_once __DIR__ . '/crud.php';

// ------------------------------------------------------------
// Excursions
// ------------------------------------------------------------

// Shared start of queries that read excursions.
// "e" and "u" are aliases for excursions and users.
function excursionBaseQuery()
{
    return "
        SELECT e.*,
               u.display_name AS organizer_name,
               -- Number of confirmed participants
               (SELECT COALESCE(SUM(r.participants), 0)
                  FROM reservations r
                 WHERE r.excursion_id = e.id
                   AND r.status = 'confirmee') AS registered,
               -- Destination names as a single string: 'Imlil, Marrakech'
               (SELECT STRING_AGG(d.name, ', ' ORDER BY d.name)
                  FROM excursion_destinations ed
                  JOIN destinations d ON d.id = ed.destination_id
                 WHERE ed.excursion_id = e.id) AS destinations
          FROM excursions e
          JOIN users u ON u.id = e.organizer_id
    ";
}

// Upcoming excursions, with optional filters.
function getPublicExcursions($search = '', $difficulty = '', $destinationId = '')
{
    $sql = excursionBaseQuery() . ' WHERE e.starts_at > NOW()';
    $values = [];

    if ($search !== '') {
        // ILIKE performs a case-insensitive search. % matches any text.
        $sql .= ' AND e.title ILIKE ?';
        $values[] = '%' . $search . '%';
    }

    if ($difficulty !== '') {
        $sql .= ' AND e.difficulty = ?';
        $values[] = $difficulty;
    }

    if ($destinationId !== '') {
        $sql .= ' AND e.id IN (SELECT excursion_id FROM excursion_destinations WHERE destination_id = ?)';
        $values[] = $destinationId;
    }

    $sql .= ' ORDER BY e.starts_at';

    return queryAll($sql, $values);
}

function getExcursionDetails($id)
{
    $sql = excursionBaseQuery() . ' WHERE e.id = ?';
    return queryOne($sql, [$id]);
}

function getMemberExcursions($userId)
{
    $sql = excursionBaseQuery() . ' WHERE e.organizer_id = ? ORDER BY e.starts_at';
    return queryAll($sql, [$userId]);
}

// Returns the list of destination ids for an excursion, e.g. [1, 6].
function getExcursionDestinationIds($excursionId)
{
    $rows = select('excursion_destinations', ['excursion_id' => $excursionId]);
    $ids = [];

    foreach ($rows as $row) {
        $ids[] = (int) $row['destination_id'];
    }

    return $ids;
}

// Replaces an excursion's destinations.
function saveExcursionDestinations($excursionId, $destinationIds)
{
    delete('excursion_destinations', ['excursion_id' => $excursionId]);

    foreach ($destinationIds as $destinationId) {
        create('excursion_destinations', [
            'excursion_id' => $excursionId,
            'destination_id' => $destinationId,
        ]);
    }
}

// Creates ($excursionId = 0) or updates an excursion with its destinations.
// Returns true if everything is saved, false otherwise.
function saveExcursion($excursionId, $userId, $data, $destinationIds)
{
    // Transaction: either everything is saved, or nothing is.
    $pdo = getDbConnection();
    $pdo->beginTransaction();

    try {
        if ($excursionId > 0) {
            update('excursions', $data, ['id' => $excursionId, 'organizer_id' => $userId]);
        } else {
            $data['organizer_id'] = $userId;
            $excursionId = create('excursions', $data);
        }

        saveExcursionDestinations($excursionId, $destinationIds);

        $pdo->commit(); // Commit changes.
        return true;
    } catch (Exception $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack(); // Roll back everything.
        }
        return false;
    }
}

// ------------------------------------------------------------
// Destinations
// ------------------------------------------------------------

function getDestinations()
{
    return queryAll('SELECT * FROM destinations ORDER BY name');
}

function destinationNameExists($name, $ignoredId = 0)
{
    $destination = queryOne(
        'SELECT id FROM destinations WHERE lower(btrim(name)) = lower(btrim(?)) AND id <> ?',
        [$name, $ignoredId]
    );

    return $destination !== null;
}

// Returns true if at least one excursion uses this destination.
function destinationIsLinked($destinationId)
{
    $links = select('excursion_destinations', ['destination_id' => $destinationId]);
    return !empty($links);
}

// ------------------------------------------------------------
// Reservations
// ------------------------------------------------------------

function getMemberReservations($userId)
{
    return queryAll(
        'SELECT r.id, r.participants, r.status, r.reserved_at,
                e.id AS excursion_id, e.title, e.starts_at
           FROM reservations r
           JOIN excursions e ON e.id = r.excursion_id
          WHERE r.user_id = ?
          ORDER BY r.reserved_at DESC',
        [$userId]
    );
}

// Returns a member's active reservation for an excursion, or null.
function getActiveReservation($userId, $excursionId)
{
    return queryOne(
        "SELECT * FROM reservations
          WHERE user_id = ?
            AND excursion_id = ?
            AND status IN ('en_attente', 'confirmee')",
        [$userId, $excursionId]
    );
}

// Checks reservation business rules.
// Returns an error message, or '' if the reservation is allowed.
function checkReservation($userId, $excursion, $participants)
{
    if (!$excursion) {
        return 'This excursion could not be found.';
    }
    if ($excursion['organizer_id'] == $userId) {
        return 'You cannot book your own excursion.';
    }
    if (strtotime($excursion['starts_at']) <= time()) {
        return 'This excursion has already started.';
    }
    if (getActiveReservation($userId, $excursion['id'])) {
        return 'You already have an active reservation for this excursion.';
    }

    $details = getExcursionDetails($excursion['id']);
    $seatsLeft = $details['capacity'] - $details['registered'];
    if ($participants > $seatsLeft) {
        return 'Not enough seats remain for this reservation.';
    }

    return '';
}

// Creates a confirmed reservation.
// Returns '' on success, otherwise an error message.
function createReservation($userId, $excursionId, $participants)
{
    $pdo = getDbConnection();
    $pdo->beginTransaction();

    try {
        // FOR UPDATE locks the excursion row so any simultaneous
        // reservation waits until this one finishes.
        $excursion = queryOne('SELECT * FROM excursions WHERE id = ? FOR UPDATE', [$excursionId]);

        $error = checkReservation($userId, $excursion, $participants);
        if ($error !== '') {
            $pdo->rollBack();
            return $error;
        }

        create('reservations', [
            'user_id' => $userId,
            'excursion_id' => $excursionId,
            'participants' => $participants,
            'status' => 'confirmee',
        ]);

        $pdo->commit();
        return '';
    } catch (Exception $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return 'The reservation could not be saved.';
    }
}

// ------------------------------------------------------------
// Statistics
// ------------------------------------------------------------

// LEFT JOIN also keeps destinations with zero excursions.
function statsDestinationsCount()
{
    return queryAll(
        'SELECT d.name, d.country, COUNT(ed.excursion_id) AS nb_excursions
           FROM destinations d
           LEFT JOIN excursion_destinations ed ON ed.destination_id = d.id
          GROUP BY d.id, d.name, d.country
          ORDER BY nb_excursions DESC, d.name'
    );
}

function statsByCountry()
{
    return queryAll(
        "SELECT country,
                COUNT(*) AS nb_excursions,
                ROUND(AVG(price), 2) AS prix_moyen
           FROM (
                -- DISTINCT: count each excursion only once per country.
                SELECT DISTINCT d.country, e.id, e.price
                  FROM destinations d
                  JOIN excursion_destinations ed ON ed.destination_id = d.id
                  JOIN excursions e ON e.id = ed.excursion_id
           ) AS excursions_par_pays
          GROUP BY country
          ORDER BY country"
    );
}

// HAVING filters groups after GROUP BY.
function statsPopularDestinations()
{
    return queryAll(
        'SELECT d.name, d.country, COUNT(ed.excursion_id) AS nb_excursions
           FROM destinations d
           JOIN excursion_destinations ed ON ed.destination_id = d.id
          GROUP BY d.id, d.name, d.country
         HAVING COUNT(ed.excursion_id) >= 3
          ORDER BY nb_excursions DESC, d.name'
    );
}
