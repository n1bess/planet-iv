-- Adminkonsole: befristete Sperren mit Grund, Protokoll aller Admin-Aktionen und ein Verlauf
-- der Rohstofflieferungen zwischen Spielern (für die Multi-Account-Prüfung).

ALTER TABLE users ADD COLUMN banned_until BIGINT NULL;
ALTER TABLE users ADD COLUMN ban_reason VARCHAR(255) NOT NULL DEFAULT '';

CREATE TABLE admin_log (
    id {id},
    admin_id BIGINT NULL,
    action VARCHAR(30) NOT NULL,
    target_user_id BIGINT NULL,
    details TEXT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL,
    FOREIGN KEY (target_user_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE INDEX admin_log_target_idx ON admin_log (target_user_id, created_at);

CREATE TABLE deliveries (
    id {id},
    sender_id BIGINT NULL,
    recipient_id BIGINT NULL,
    stahl DOUBLE NOT NULL DEFAULT 0,
    wasser DOUBLE NOT NULL DEFAULT 0,
    uran DOUBLE NOT NULL DEFAULT 0,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE SET NULL,
    FOREIGN KEY (recipient_id) REFERENCES users (id) ON DELETE SET NULL
){table};
CREATE INDEX deliveries_pair_idx ON deliveries (sender_id, recipient_id);
