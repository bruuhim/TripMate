-- TripMate Business Questions
-- Only confirmed reservations take up seats (RG5).

-- 1. List of excursions with their organizer's name
SELECT e.id, e.title, u.display_name AS organizer
FROM excursions e
JOIN users u ON u.id = e.organizer_id
ORDER BY e.starts_at;

-- 2. How many excursions does each user organize?
SELECT u.id, u.display_name, COUNT(e.id) AS excursion_count
FROM users u
LEFT JOIN excursions e ON e.organizer_id = u.id
GROUP BY u.id, u.display_name
ORDER BY excursion_count DESC, u.display_name;

-- 3. Which destinations are linked to each excursion?
SELECT e.id, e.title, d.name AS destination, d.country
FROM excursions e
JOIN excursion_destinations ed ON ed.excursion_id = e.id
JOIN destinations d ON d.id = ed.destination_id
ORDER BY e.id, d.name;

-- 4. How many excursions are linked to each destination?
SELECT d.id, d.name, d.country, COUNT(ed.excursion_id) AS excursion_count
FROM destinations d
LEFT JOIN excursion_destinations ed ON ed.destination_id = d.id
GROUP BY d.id, d.name, d.country
ORDER BY excursion_count DESC, d.name;

-- 5. How many excursions and what is the average price per destination country?
-- DISTINCT prevents counting an excursion twice when it covers two cities in the same country.
SELECT country,
       COUNT(*) AS excursion_count,
       ROUND(AVG(price), 2) AS avg_price
FROM (
    SELECT DISTINCT d.country, e.id, e.price
    FROM destinations d
    JOIN excursion_destinations ed ON ed.destination_id = d.id
    JOIN excursions e ON e.id = ed.excursion_id
) AS excursions_by_country
GROUP BY country
ORDER BY country;

-- 6. Which destinations are linked to at least 3 excursions?
SELECT d.id, d.name, COUNT(ed.excursion_id) AS excursion_count
FROM destinations d
JOIN excursion_destinations ed ON ed.destination_id = d.id
GROUP BY d.id, d.name
HAVING COUNT(ed.excursion_id) >= 3
ORDER BY excursion_count DESC, d.name;

-- 7. Which users do not organize any excursions?
SELECT u.id, u.display_name, u.email
FROM users u
LEFT JOIN excursions e ON e.organizer_id = u.id
WHERE e.id IS NULL
ORDER BY u.display_name;

-- 8. Which destinations are not linked to any excursions?
SELECT d.id, d.name, d.country
FROM destinations d
LEFT JOIN excursion_destinations ed ON ed.destination_id = d.id
WHERE ed.excursion_id IS NULL
ORDER BY d.name;

-- 9. Top 3 organizers offering the most total seats
SELECT u.id, u.display_name, SUM(e.capacity) AS total_seats
FROM users u
JOIN excursions e ON e.organizer_id = u.id
GROUP BY u.id, u.display_name
ORDER BY total_seats DESC, u.display_name
LIMIT 3;

-- 10. How many participants are registered for each excursion?
SELECT e.id, e.title,
       COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS registered_participants
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
GROUP BY e.id, e.title
ORDER BY e.id;

-- 11. Which excursions have no reservations at all?
SELECT e.id, e.title
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
WHERE r.id IS NULL
ORDER BY e.title;

-- 12. Which members have booked at least 2 excursions?
SELECT u.id, u.display_name, COUNT(DISTINCT r.excursion_id) AS booked_excursions
FROM users u
JOIN reservations r ON r.user_id = u.id
WHERE r.status IN ('en_attente', 'confirmee')
GROUP BY u.id, u.display_name
HAVING COUNT(DISTINCT r.excursion_id) >= 2
ORDER BY booked_excursions DESC, u.display_name;

-- 13. How many seats remain available for each excursion?
SELECT e.id, e.title, e.capacity,
       COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS seats_taken,
       e.capacity - COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS seats_remaining
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
GROUP BY e.id, e.title, e.capacity
ORDER BY e.id;

-- 14. Which excursions have reached maximum capacity?
SELECT e.id, e.title, e.capacity,
       COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS registered_participants
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
GROUP BY e.id, e.title, e.capacity
HAVING COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) >= e.capacity
ORDER BY e.title;
