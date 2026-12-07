ALTER TABLE bot_settings ADD COLUMN public_url TEXT NOT NULL DEFAULT 'http://localhost:8080';

CREATE TABLE bot_unlinked_notices (
    kick_user_id BIGINT PRIMARY KEY,
    last_notice_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE bot_settings ADD CONSTRAINT bot_settings_public_url_check CHECK (public_url <> '');
