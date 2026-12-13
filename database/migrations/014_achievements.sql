-- Erfolge: einmal erreichte Abzeichen je Spieler.

CREATE TABLE achievements (
    user_id BIGINT NOT NULL,
    achievement VARCHAR(40) NOT NULL,
    achieved_at BIGINT NOT NULL,
    PRIMARY KEY (user_id, achievement),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
){table};
