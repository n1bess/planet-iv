-- Mars Battle – Grundschema
-- Platzhalter: {id} = Primärschlüssel mit Autoinkrement, {table} = Tabellenoptionen.
-- Der Migrator ersetzt sie passend für MySQL/MariaDB bzw. SQLite.
-- Alle Zeitangaben sind Unix-Zeitstempel (UTC).

CREATE TABLE users (
    id {id},
    name VARCHAR(50) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role INTEGER NOT NULL DEFAULT 1,
    created_at BIGINT NOT NULL,
    activated_at BIGINT NULL,
    activation_token VARCHAR(64) NULL,
    reset_token_hash VARCHAR(64) NULL,
    reset_expires_at BIGINT NULL,
    last_active_at BIGINT NOT NULL DEFAULT 0,
    last_login_at BIGINT NOT NULL DEFAULT 0,
    last_logout_at BIGINT NOT NULL DEFAULT 0,
    last_ip VARCHAR(45) NOT NULL DEFAULT '',
    last_user_agent VARCHAR(255) NOT NULL DEFAULT '',
    vacation_mode INTEGER NOT NULL DEFAULT 0,
    vacation_since BIGINT NULL,
    banned INTEGER NOT NULL DEFAULT 0,
    home_sector_id BIGINT NULL,
    profile_text TEXT NULL,
    signature VARCHAR(160) NOT NULL DEFAULT '',
    alliance_id BIGINT NULL,
    alliance_rank VARCHAR(50) NOT NULL DEFAULT '',
    alliance_admin INTEGER NOT NULL DEFAULT 0,
    avatar_ext VARCHAR(4) NULL,
    show_tips INTEGER NOT NULL DEFAULT 1,
    sector_view VARCHAR(10) NOT NULL DEFAULT 'grafik',
    points BIGINT NOT NULL DEFAULT 0,
    military_points BIGINT NOT NULL DEFAULT 0,
    economy_points BIGINT NOT NULL DEFAULT 0,
    expansion_points DOUBLE NOT NULL DEFAULT 0,
    expansion_updated_at BIGINT NOT NULL DEFAULT 0,
    deletion_requested_at BIGINT NULL,
    deletion_reason TEXT NULL
){table};
CREATE UNIQUE INDEX users_name_unique ON users (name);
CREATE UNIQUE INDEX users_email_unique ON users (email);
CREATE INDEX users_alliance_idx ON users (alliance_id);
CREATE INDEX users_points_idx ON users (points);

CREATE TABLE sectors (
    id {id},
    user_id BIGINT NOT NULL,
    name VARCHAR(50) NOT NULL,
    x INTEGER NOT NULL,
    y INTEGER NOT NULL,
    deposit_stahl DOUBLE NOT NULL DEFAULT 0,
    deposit_wasser DOUBLE NOT NULL DEFAULT 0,
    deposit_uran DOUBLE NOT NULL DEFAULT 0,
    geld DOUBLE NOT NULL DEFAULT 0,
    stahl DOUBLE NOT NULL DEFAULT 0,
    wasser DOUBLE NOT NULL DEFAULT 0,
    uran DOUBLE NOT NULL DEFAULT 0,
    created_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
){table};
CREATE UNIQUE INDEX sectors_coordinates_unique ON sectors (x, y);
CREATE INDEX sectors_user_idx ON sectors (user_id);

CREATE TABLE buildings (
    sector_id BIGINT NOT NULL,
    type VARCHAR(30) NOT NULL,
    level INTEGER NOT NULL,
    field INTEGER NOT NULL,
    PRIMARY KEY (sector_id, type),
    FOREIGN KEY (sector_id) REFERENCES sectors (id) ON DELETE CASCADE
){table};
CREATE UNIQUE INDEX buildings_field_unique ON buildings (sector_id, field);

CREATE TABLE orders (
    id {id},
    user_id BIGINT NOT NULL,
    sector_id BIGINT NOT NULL,
    kind VARCHAR(10) NOT NULL,
    subject VARCHAR(30) NOT NULL,
    level INTEGER NOT NULL DEFAULT 1,
    field INTEGER NULL,
    category VARCHAR(20) NULL,
    started_at BIGINT NOT NULL,
    finishes_at BIGINT NOT NULL,
    points INTEGER NOT NULL DEFAULT 0,
    military_points INTEGER NOT NULL DEFAULT 0,
    economy_points INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (sector_id) REFERENCES sectors (id) ON DELETE CASCADE
){table};
CREATE INDEX orders_due_idx ON orders (finishes_at);
CREATE INDEX orders_sector_idx ON orders (sector_id, kind);
CREATE INDEX orders_user_idx ON orders (user_id, kind);

CREATE TABLE units (
    sector_id BIGINT NOT NULL,
    type VARCHAR(30) NOT NULL,
    quantity BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (sector_id, type),
    FOREIGN KEY (sector_id) REFERENCES sectors (id) ON DELETE CASCADE
){table};

CREATE TABLE research (
    user_id BIGINT NOT NULL,
    type VARCHAR(30) NOT NULL,
    level INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, type),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
){table};

CREATE TABLE movements (
    id {id},
    user_id BIGINT NOT NULL,
    kind VARCHAR(12) NOT NULL,
    origin_sector_id BIGINT NULL,
    target_sector_id BIGINT NULL,
    origin_x INTEGER NOT NULL,
    origin_y INTEGER NOT NULL,
    target_x INTEGER NOT NULL,
    target_y INTEGER NOT NULL,
    departed_at BIGINT NOT NULL,
    arrives_at BIGINT NOT NULL,
    stahl DOUBLE NOT NULL DEFAULT 0,
    wasser DOUBLE NOT NULL DEFAULT 0,
    uran DOUBLE NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (origin_sector_id) REFERENCES sectors (id) ON DELETE SET NULL,
    FOREIGN KEY (target_sector_id) REFERENCES sectors (id) ON DELETE SET NULL
){table};
CREATE INDEX movements_due_idx ON movements (arrives_at);
CREATE INDEX movements_user_idx ON movements (user_id);

CREATE TABLE movement_units (
    movement_id BIGINT NOT NULL,
    type VARCHAR(30) NOT NULL,
    quantity BIGINT NOT NULL,
    PRIMARY KEY (movement_id, type),
    FOREIGN KEY (movement_id) REFERENCES movements (id) ON DELETE CASCADE
){table};

CREATE TABLE investments (
    id {id},
    user_id BIGINT NOT NULL,
    sector_id BIGINT NULL,
    capital BIGINT NOT NULL,
    rate INTEGER NOT NULL,
    days INTEGER NOT NULL,
    payout BIGINT NOT NULL,
    created_at BIGINT NOT NULL,
    matures_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (sector_id) REFERENCES sectors (id) ON DELETE SET NULL
){table};
CREATE INDEX investments_user_idx ON investments (user_id);

CREATE TABLE hack_reports (
    id {id},
    hacker_id BIGINT NOT NULL,
    victim_id BIGINT NULL,
    kind VARCHAR(10) NOT NULL,
    x INTEGER NOT NULL,
    y INTEGER NOT NULL,
    data TEXT NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (hacker_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (victim_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE INDEX hack_reports_hacker_idx ON hack_reports (hacker_id);

CREATE TABLE transfers (
    id {id},
    sender_id BIGINT NULL,
    recipient_id BIGINT NULL,
    amount BIGINT NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE SET NULL,
    FOREIGN KEY (recipient_id) REFERENCES users (id) ON DELETE SET NULL
){table};

CREATE TABLE messages (
    id {id},
    sender_id BIGINT NULL,
    recipient_id BIGINT NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'nachricht',
    subject VARCHAR(100) NOT NULL,
    body TEXT NOT NULL,
    created_at BIGINT NOT NULL,
    read_at BIGINT NULL,
    replied INTEGER NOT NULL DEFAULT 0,
    sender_deleted INTEGER NOT NULL DEFAULT 0,
    recipient_deleted INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE SET NULL,
    FOREIGN KEY (recipient_id) REFERENCES users (id) ON DELETE CASCADE
){table};
CREATE INDEX messages_inbox_idx ON messages (recipient_id, recipient_deleted, created_at);
CREATE INDEX messages_outbox_idx ON messages (sender_id, sender_deleted, created_at);

CREATE TABLE alliances (
    id {id},
    name VARCHAR(50) NOT NULL,
    tag VARCHAR(5) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    founder_id BIGINT NULL,
    founded_at BIGINT NOT NULL,
    description TEXT NULL,
    website VARCHAR(255) NOT NULL DEFAULT '',
    board_enabled INTEGER NOT NULL DEFAULT 1,
    treasury DOUBLE NOT NULL DEFAULT 0,
    avatar_ext VARCHAR(4) NULL,
    FOREIGN KEY (founder_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE UNIQUE INDEX alliances_name_unique ON alliances (name);
CREATE UNIQUE INDEX alliances_tag_unique ON alliances (tag);

CREATE TABLE alliance_posts (
    id {id},
    alliance_id BIGINT NOT NULL,
    user_id BIGINT NULL,
    body TEXT NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (alliance_id) REFERENCES alliances (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE INDEX alliance_posts_alliance_idx ON alliance_posts (alliance_id, created_at);

CREATE TABLE alliance_log (
    id {id},
    alliance_id BIGINT NOT NULL,
    category VARCHAR(12) NOT NULL,
    text VARCHAR(255) NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (alliance_id) REFERENCES alliances (id) ON DELETE CASCADE
){table};
CREATE INDEX alliance_log_alliance_idx ON alliance_log (alliance_id, created_at);

CREATE TABLE contracts (
    id {id},
    requester_id BIGINT NOT NULL,
    partner_id BIGINT NOT NULL,
    type VARCHAR(20) NOT NULL,
    status VARCHAR(10) NOT NULL,
    created_at BIGINT NOT NULL,
    valid_until BIGINT NULL,
    FOREIGN KEY (requester_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (partner_id) REFERENCES users (id) ON DELETE CASCADE
){table};
CREATE UNIQUE INDEX contracts_pair_unique ON contracts (requester_id, partner_id);
CREATE INDEX contracts_partner_idx ON contracts (partner_id);

CREATE TABLE forum_categories (
    id {id},
    name VARCHAR(145) NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
){table};

CREATE TABLE forum_boards (
    id {id},
    category_id BIGINT NOT NULL,
    name VARCHAR(145) NOT NULL,
    description VARCHAR(450) NOT NULL DEFAULT '',
    write_role INTEGER NOT NULL DEFAULT 1,
    position INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES forum_categories (id) ON DELETE CASCADE
){table};

CREATE TABLE forum_threads (
    id {id},
    board_id BIGINT NOT NULL,
    title VARCHAR(145) NOT NULL,
    author_id BIGINT NULL,
    created_at BIGINT NOT NULL,
    last_post_at BIGINT NOT NULL,
    done INTEGER NOT NULL DEFAULT 0,
    locked INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (board_id) REFERENCES forum_boards (id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE INDEX forum_threads_board_idx ON forum_threads (board_id, last_post_at);

CREATE TABLE forum_posts (
    id {id},
    thread_id BIGINT NOT NULL,
    author_id BIGINT NULL,
    body TEXT NOT NULL,
    created_at BIGINT NOT NULL,
    edited_at BIGINT NULL,
    FOREIGN KEY (thread_id) REFERENCES forum_threads (id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE INDEX forum_posts_thread_idx ON forum_posts (thread_id, id);
CREATE INDEX forum_posts_author_idx ON forum_posts (author_id);

CREATE TABLE forum_reads (
    user_id BIGINT NOT NULL,
    thread_id BIGINT NOT NULL,
    read_at BIGINT NOT NULL,
    PRIMARY KEY (user_id, thread_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (thread_id) REFERENCES forum_threads (id) ON DELETE CASCADE
){table};

CREATE TABLE forum_reports (
    id {id},
    post_id BIGINT NOT NULL,
    reporter_id BIGINT NOT NULL,
    created_at BIGINT NOT NULL,
    resolved INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (post_id) REFERENCES forum_posts (id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users (id) ON DELETE CASCADE
){table};

CREATE TABLE network_entries (
    id {id},
    user_id BIGINT NOT NULL,
    partner_id BIGINT NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '',
    created_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (partner_id) REFERENCES users (id) ON DELETE CASCADE
){table};
CREATE UNIQUE INDEX network_entries_pair_unique ON network_entries (user_id, partner_id);

CREATE TABLE deputies (
    user_id BIGINT NOT NULL PRIMARY KEY,
    deputy_id BIGINT NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (deputy_id) REFERENCES users (id) ON DELETE CASCADE
){table};

CREATE TABLE tickets (
    id {id},
    user_id BIGINT NULL,
    category VARCHAR(20) NOT NULL,
    body TEXT NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '',
    status VARCHAR(10) NOT NULL DEFAULT 'offen',
    created_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
){table};

CREATE TABLE bookmarks (
    id {id},
    user_id BIGINT NOT NULL,
    x INTEGER NOT NULL,
    y INTEGER NOT NULL,
    note VARCHAR(200) NOT NULL DEFAULT '',
    created_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
){table};

CREATE TABLE spaceports (
    id {id},
    name VARCHAR(50) NOT NULL,
    x INTEGER NOT NULL,
    y INTEGER NOT NULL
){table};

CREATE TABLE market_offers (
    id {id},
    spaceport_id BIGINT NOT NULL,
    seller_id BIGINT NOT NULL,
    sector_id BIGINT NOT NULL,
    resource VARCHAR(10) NOT NULL,
    quantity BIGINT NOT NULL,
    price_per_unit DOUBLE NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (spaceport_id) REFERENCES spaceports (id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (sector_id) REFERENCES sectors (id) ON DELETE CASCADE
){table};
CREATE INDEX market_offers_spaceport_idx ON market_offers (spaceport_id, resource);

CREATE TABLE login_attempts (
    id {id},
    ip VARCHAR(45) NOT NULL,
    identifier VARCHAR(190) NOT NULL,
    created_at BIGINT NOT NULL
){table};
CREATE INDEX login_attempts_lookup_idx ON login_attempts (ip, created_at);
