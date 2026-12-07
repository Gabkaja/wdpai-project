ALTER TABLE users ADD COLUMN kick_points INTEGER NOT NULL DEFAULT 0;

ALTER TABLE users ADD CONSTRAINT users_kick_points_check CHECK (kick_points >= 0);
