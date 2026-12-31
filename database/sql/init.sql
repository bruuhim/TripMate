-- Creates the TripMate tables and seed data.
-- This file runs automatically when the database starts for the first time.
-- BEGIN ... COMMIT: either the entire script succeeds, or nothing is created.
BEGIN;
SET LOCAL TIME ZONE 'Africa/Casablanca';

-- Member and administrator accounts
CREATE TABLE users (
    id            INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    display_name  VARCHAR(100) NOT NULL CHECK (btrim(display_name) <> ''),
    email         VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(10) NOT NULL DEFAULT 'member',
    registered_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT valid_user_role CHECK (role IN ('member', 'admin')),
    CONSTRAINT valid_email CHECK (email ~ '^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$'),
    CONSTRAINT valid_hash_format CHECK (
        length(password_hash) >= 60 AND
        (password_hash LIKE '$argon2id$%' OR password_hash LIKE '$2y$%')
    )
);

-- An email address can only be used once, regardless of letter case.
CREATE UNIQUE INDEX users_email_unique ON users (lower(email));

-- Cities and places visited
CREATE TABLE destinations (
    id          INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name        VARCHAR(120) NOT NULL CHECK (btrim(name) <> ''),
    country     VARCHAR(80) NOT NULL CHECK (btrim(country) <> ''),
    description TEXT NOT NULL CHECK (btrim(description) <> '')
);

CREATE UNIQUE INDEX destinations_name_unique ON destinations (lower(btrim(name)));

-- Excursions. image_path stores only the image path.
-- ON DELETE CASCADE: deleting an account also deletes its excursions.
CREATE TABLE excursions (
    id             INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title          VARCHAR(150) NOT NULL CHECK (btrim(title) <> ''),
    description    TEXT NOT NULL CHECK (btrim(description) <> ''),
    starts_at      TIMESTAMPTZ NOT NULL CHECK (isfinite(starts_at)),
    meeting_point  VARCHAR(180) NOT NULL CHECK (btrim(meeting_point) <> ''),
    capacity       INTEGER NOT NULL CHECK (capacity > 0),
    price          NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (price >= 0 AND price <> 'NaN'),
    difficulty     VARCHAR(15) NOT NULL,
    organizer_id   INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    image_path     VARCHAR(255) NOT NULL CHECK (btrim(image_path) <> ''),

    CONSTRAINT valid_excursion_difficulty CHECK (difficulty IN ('facile', 'intermediaire', 'difficile'))
);

-- Indexes speed up lookups on these columns.
CREATE INDEX excursions_organizer_index ON excursions (organizer_id);
CREATE INDEX excursions_date_index ON excursions (starts_at);
CREATE INDEX excursions_difficulty_index ON excursions (difficulty);

-- Join table (many-to-many) between excursions and destinations.
-- ON DELETE RESTRICT: prevents deleting a destination that is still in use.
CREATE TABLE excursion_destinations (
    excursion_id   INTEGER NOT NULL REFERENCES excursions(id) ON DELETE CASCADE,
    destination_id INTEGER NOT NULL REFERENCES destinations(id) ON DELETE RESTRICT,
    PRIMARY KEY (excursion_id, destination_id)
);

CREATE INDEX excursion_destinations_destination_index ON excursion_destinations (destination_id);

-- Reservations made by members
CREATE TABLE reservations (
    id           INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    excursion_id INTEGER NOT NULL REFERENCES excursions(id) ON DELETE CASCADE,
    reserved_at  TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    participants INTEGER NOT NULL CHECK (participants > 0),
    status       VARCHAR(15) NOT NULL DEFAULT 'confirmee',

    CONSTRAINT valid_reservation_status CHECK (status IN ('en_attente', 'confirmee', 'annulee'))
);

CREATE INDEX reservations_user_index ON reservations (user_id);
CREATE INDEX reservations_excursion_index ON reservations (excursion_id);

-- RG4: a member cannot have two active reservations for the same excursion.
CREATE UNIQUE INDEX reservations_active_unique
    ON reservations (user_id, excursion_id)
    WHERE status IN ('en_attente', 'confirmee');

-- Trigger 1: an excursion must start in the future.
-- NEW = the new row, OLD = the previous row.
CREATE FUNCTION check_excursion_date()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.starts_at = OLD.starts_at THEN
        RETURN NEW;
    END IF;

    IF NEW.starts_at <= clock_timestamp() THEN
        RAISE EXCEPTION 'The excursion must start in the future.'
            USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER excursion_future_date
BEFORE INSERT OR UPDATE OF starts_at ON excursions
FOR EACH ROW EXECUTE FUNCTION check_excursion_date();

-- Trigger 2: an excursion must have at least one destination.
-- INITIALLY DEFERRED: the check waits until the end of the transaction (COMMIT).
CREATE FUNCTION check_excursion_has_destination()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    target_id INTEGER;
BEGIN
    IF TG_TABLE_NAME = 'excursions' THEN
        target_id := NEW.id;
    ELSE
        target_id := OLD.excursion_id;
    END IF;

    PERFORM id FROM excursions WHERE id = target_id FOR NO KEY UPDATE;
    IF NOT FOUND THEN
        RETURN NULL;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM excursion_destinations WHERE excursion_id = target_id) THEN
        RAISE EXCEPTION 'Excursion % must have at least one destination.', target_id
            USING ERRCODE = '23514';
    END IF;
    RETURN NULL;
END;
$$;

CREATE CONSTRAINT TRIGGER excursion_needs_destination
AFTER INSERT OR UPDATE OF id ON excursions
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION check_excursion_has_destination();

CREATE CONSTRAINT TRIGGER excursion_keeps_destination
AFTER DELETE OR UPDATE OF excursion_id ON excursion_destinations
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION check_excursion_has_destination();

-- Trigger 3: reservation rules enforced a second time at the database level.
CREATE FUNCTION check_reservation_rules()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    organizer INTEGER;
    seats INTEGER;
    taken INTEGER;
BEGIN
    SELECT organizer_id, capacity
      INTO organizer, seats
      FROM excursions
     WHERE id = NEW.excursion_id
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Unknown excursion.'
            USING ERRCODE = '23503';
    END IF;

    -- RG7: organizers cannot book their own excursion.
    IF organizer = NEW.user_id THEN
        RAISE EXCEPTION 'Organizer cannot book their own excursion.'
            USING ERRCODE = '23514';
    END IF;

    -- RG5: only confirmed reservations take up seats.
    IF NEW.status = 'confirmee' THEN
        SELECT COALESCE(SUM(participants), 0)
          INTO taken
          FROM reservations
         WHERE excursion_id = NEW.excursion_id
           AND status = 'confirmee'
           AND id IS DISTINCT FROM NEW.id;

        IF taken + NEW.participants > seats THEN
            RAISE EXCEPTION 'Not enough seats available.'
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER reservation_business_rules
BEFORE INSERT OR UPDATE OF user_id, excursion_id, participants, status ON reservations
FOR EACH ROW EXECUTE FUNCTION check_reservation_rules();

-- Password for all test accounts: TripMate2026!
INSERT INTO users (display_name, email, password_hash, role, registered_at) VALUES
    ('Nora El Fassi', 'nora@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'admin', CURRENT_TIMESTAMP - INTERVAL '140 days'),
    ('Salma Amrani', 'salma@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '110 days'),
    ('Youssef Bennis', 'youssef@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '95 days'),
    ('Lina Idrissi', 'lina@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '80 days'),
    ('Amine Alaoui', 'amine@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '60 days'),
    ('Hana Mansouri', 'hana@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '25 days'),
    ('Omar Naji', 'omar@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '12 days');

INSERT INTO destinations (name, country, description) VALUES
    ('Marrakech', 'Morocco', 'Medina, souks, and gardens at the foot of the Atlas Mountains.'),
    ('Chefchaouen', 'Morocco', 'The Blue Pearl of the Rif Mountains, alleys, and viewpoints.'),
    ('Merzouga', 'Morocco', 'Gateway to the Sahara and the dunes of Erg Chebbi.'),
    ('Essaouira', 'Morocco', 'Atlantic port town, ramparts, and steady wind for kitesurfing.'),
    ('Fez', 'Morocco', 'Medieval medina, historic madrasas, and traditional crafts.'),
    ('Imlil', 'Morocco', 'Starting village for hikes toward Mount Toubkal.'),
    ('Agadir', 'Morocco', 'Seaside resort town, beach, and coastal promenade.'),
    ('Lisbon', 'Portugal', 'Hills, trams, and scenic viewpoints overlooking the Tagus.'),
    ('Barcelona', 'Spain', 'Modernist architecture and Mediterranean seafront.'),
    ('Dakhla', 'Morocco', 'Atlantic lagoon not yet included in the catalog.'),
    ('Tangier', 'Morocco', 'The Strait, kasbah, and northern coastal light.'),
    ('Ouarzazate', 'Morocco', 'Kasbahs, cinema studios, and the gateway to the desert.');

INSERT INTO excursions (title, description, starts_at, meeting_point, capacity, price, difficulty, organizer_id, image_path) VALUES
    ('Atlas Mountains Hike', 'Full-day hike between Berber villages and terraced farms.',
     CURRENT_DATE + 4 + TIME '07:30', 'Imlil village square', 12, 180.00, 'difficile', 2,
     '/public/images/excursions/atlas-hike.jpg'),
    ('Marrakech Medina', 'Guided tour of the souks, Koutoubia Mosque, and Secret Gardens.',
     CURRENT_DATE + 5 + TIME '09:00', 'Jemaa el-Fna square fountain', 16, 90.00, 'facile', 2,
     '/public/images/excursions/marrakech-medina.jpg'),
    ('Sunset in Essaouira', 'Walk along the ramparts followed by tea overlooking the ocean.',
     CURRENT_DATE + 6 + TIME '16:00', 'Porte de la Marine', 14, 70.00, 'facile', 2,
     '/public/images/excursions/essaouira-sunset.jpg'),
    ('Merzouga Dunes', '4x4 desert tour, sunset over the dunes, and overnight camp.',
     CURRENT_DATE + 8 + TIME '08:00', 'Kasbah guesthouse parking, Merzouga', 10, 420.00, 'intermediaire', 3,
     '/public/images/excursions/merzouga-dunes.jpg'),
    ('Blue City of Chefchaouen', 'Explore the blue alleys, the kasbah, and the Spanish Mosque viewpoint.',
     CURRENT_DATE + 9 + TIME '10:00', 'Outa el-Hammam Square', 15, 110.00, 'facile', 3,
     '/public/images/excursions/chefchaouen.jpg'),
    ('Cultural Fez', 'Madrasas, tanneries, and artisan workshops inside the medina.',
     CURRENT_DATE + 11 + TIME '09:30', 'Bab Bou Jeloud', 12, 130.00, 'intermediaire', 3,
     '/public/images/excursions/fes-medina.jpg'),
    ('Agadir Beach & Promenade', 'Free morning on the sand followed by a grilled fish lunch.',
     CURRENT_DATE + 7 + TIME '10:00', 'Agadir Marina entrance', 20, 0.00, 'facile', 4,
     '/public/images/excursions/agadir-beach.jpg'),
    ('Beginner Surf in Agadir', 'Introductory surf lesson with instructor, board, and wetsuit included.',
     CURRENT_DATE + 10 + TIME '08:30', 'Surf school, Agadir beach', 8, 250.00, 'intermediaire', 4,
     '/public/images/excursions/agadir-surf.jpg'),
    ('Weekend in Lisbon', 'Alfama, Belem, and panoramic viewpoints along the tram lines.',
     CURRENT_DATE + 18 + TIME '09:00', 'Santa Apolonia Station', 12, 890.00, 'facile', 4,
     '/public/images/excursions/lisbon.jpg'),
    ('Modernist Barcelona', 'Sagrada Familia, Passeig de Gracia, and the waterfront.',
     CURRENT_DATE + 20 + TIME '10:00', 'Placa de Catalunya', 14, 760.00, 'facile', 5,
     '/public/images/excursions/barcelona.jpg'),
    ('Tangier & the Strait', 'Kasbah, Caves of Hercules, and views across two continents.',
     CURRENT_DATE + 13 + TIME '09:00', 'Grand Socco', 16, 140.00, 'intermediaire', 5,
     '/public/images/excursions/tanger.jpg'),
    ('Night Under the Stars', 'Desert bivouac in the dunes, nomadic dinner, and stargazing.',
     CURRENT_DATE + 15 + TIME '15:00', 'Desert lodge, Merzouga', 8, 380.00, 'intermediaire', 5,
     '/public/images/excursions/desert-night.jpg'),
    ('Toubkal Summit Trek', 'Approach trek up to the refuge at a steady pace.',
     CURRENT_DATE + 21 + TIME '06:30', 'Imlil guides office', 6, 320.00, 'difficile', 2,
     '/public/images/excursions/toubkal-trek.jpg');

INSERT INTO excursion_destinations (excursion_id, destination_id) VALUES
    (1, 6), (1, 1),
    (2, 1),
    (3, 4),
    (4, 3), (4, 12),
    (5, 2),
    (6, 5),
    (7, 7),
    (8, 7),
    (9, 8),
    (10, 9),
    (11, 11),
    (12, 3),
    (13, 6), (13, 1);

INSERT INTO reservations (user_id, excursion_id, reserved_at, participants, status) VALUES
    (3, 1, CURRENT_TIMESTAMP - INTERVAL '6 days', 2, 'confirmee'),
    (4, 1, CURRENT_TIMESTAMP - INTERVAL '5 days', 1, 'confirmee'),
    (6, 2, CURRENT_TIMESTAMP - INTERVAL '4 days', 3, 'confirmee'),
    (7, 2, CURRENT_TIMESTAMP - INTERVAL '3 days', 2, 'en_attente'),
    (3, 3, CURRENT_TIMESTAMP - INTERVAL '8 days', 2, 'confirmee'),
    (4, 3, CURRENT_TIMESTAMP - INTERVAL '2 days', 1, 'annulee'),
    (2, 4, CURRENT_TIMESTAMP - INTERVAL '7 days', 2, 'confirmee'),
    (6, 4, CURRENT_TIMESTAMP - INTERVAL '4 days', 1, 'confirmee'),
    (4, 5, CURRENT_TIMESTAMP - INTERVAL '5 days', 2, 'confirmee'),
    (7, 5, CURRENT_TIMESTAMP - INTERVAL '3 days', 1, 'confirmee'),
    (2, 6, CURRENT_TIMESTAMP - INTERVAL '6 days', 1, 'confirmee'),
    (6, 7, CURRENT_TIMESTAMP - INTERVAL '2 days', 4, 'confirmee'),
    (3, 7, CURRENT_TIMESTAMP - INTERVAL '1 day', 2, 'confirmee'),
    (5, 8, CURRENT_TIMESTAMP - INTERVAL '3 days', 2, 'confirmee'),
    (7, 9, CURRENT_TIMESTAMP - INTERVAL '4 days', 1, 'confirmee'),
    (2, 10, CURRENT_TIMESTAMP - INTERVAL '5 days', 2, 'confirmee'),
    (6, 11, CURRENT_TIMESTAMP - INTERVAL '2 days', 2, 'confirmee'),
    (3, 13, CURRENT_TIMESTAMP - INTERVAL '9 days', 2, 'confirmee'),
    (4, 13, CURRENT_TIMESTAMP - INTERVAL '8 days', 2, 'confirmee'),
    (6, 13, CURRENT_TIMESTAMP - INTERVAL '7 days', 2, 'confirmee');

COMMIT;
