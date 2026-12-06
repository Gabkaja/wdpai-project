CREATE TABLE bot_settings (
    id SMALLINT PRIMARY KEY DEFAULT 1,
    enabled BOOLEAN NOT NULL DEFAULT FALSE,
    command_prefix VARCHAR(3) NOT NULL DEFAULT '!',
    language VARCHAR(2) NOT NULL DEFAULT 'en',
    points_per_message INTEGER NOT NULL DEFAULT 1,
    message_cooldown_seconds INTEGER NOT NULL DEFAULT 30,
    subscriber_multiplier NUMERIC(4,2) NOT NULL DEFAULT 2.00,
    live_only BOOLEAN NOT NULL DEFAULT TRUE,
    unlinked_notice_cooldown_seconds INTEGER NOT NULL DEFAULT 300,
    command_cooldown_seconds INTEGER NOT NULL DEFAULT 5,
    global_command_cooldown_seconds INTEGER NOT NULL DEFAULT 1,
    muted_until TIMESTAMPTZ NULL,
    is_live BOOLEAN NOT NULL DEFAULT FALSE,
    live_updated_at TIMESTAMPTZ NULL,
    last_webhook_at TIMESTAMPTZ NULL,
    broadcaster_user_id BIGINT NULL,
    broadcaster_slug VARCHAR(50) NULL,
    event_retention_days INTEGER NOT NULL DEFAULT 7,
    log_retention_days INTEGER NOT NULL DEFAULT 30,
    public_key TEXT NULL,
    public_key_fetched_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT bot_settings_single_row_check CHECK (id = 1),
    CONSTRAINT bot_settings_language_check CHECK (language IN ('en', 'pl')),
    CONSTRAINT bot_settings_points_per_message_check CHECK (points_per_message BETWEEN 0 AND 1000),
    CONSTRAINT bot_settings_message_cooldown_check CHECK (message_cooldown_seconds >= 0),
    CONSTRAINT bot_settings_subscriber_multiplier_check CHECK (subscriber_multiplier >= 1.00),
    CONSTRAINT bot_settings_unlinked_notice_cooldown_check CHECK (unlinked_notice_cooldown_seconds >= 0),
    CONSTRAINT bot_settings_command_cooldown_check CHECK (command_cooldown_seconds >= 0),
    CONSTRAINT bot_settings_global_command_cooldown_check CHECK (global_command_cooldown_seconds >= 0),
    CONSTRAINT bot_settings_event_retention_check CHECK (event_retention_days BETWEEN 1 AND 365),
    CONSTRAINT bot_settings_log_retention_check CHECK (log_retention_days BETWEEN 1 AND 3650)
);

INSERT INTO bot_settings DEFAULT VALUES;

CREATE TABLE bot_credentials (
    id SMALLINT PRIMARY KEY DEFAULT 1,
    access_token TEXT NULL,
    refresh_token TEXT NULL,
    token_expires_at TIMESTAMPTZ NULL,
    scopes TEXT NULL,
    bot_user_id BIGINT NULL,
    bot_username VARCHAR(50) NULL,
    connected_at TIMESTAMPTZ NULL,
    last_refresh_at TIMESTAMPTZ NULL,
    last_refresh_error TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT bot_credentials_single_row_check CHECK (id = 1)
);

INSERT INTO bot_credentials DEFAULT VALUES;

CREATE TABLE bot_commands (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    command VARCHAR(32) NOT NULL UNIQUE,
    is_builtin BOOLEAN NOT NULL DEFAULT FALSE,
    enabled BOOLEAN NOT NULL DEFAULT TRUE,
    cooldown_seconds INTEGER NOT NULL DEFAULT 5,
    response_template TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT bot_commands_command_check CHECK (command <> ''),
    CONSTRAINT bot_commands_cooldown_check CHECK (cooldown_seconds >= 0)
);

CREATE TABLE bot_command_aliases (
    alias VARCHAR(32) PRIMARY KEY,
    command_id BIGINT NOT NULL REFERENCES bot_commands (id) ON DELETE CASCADE,
    CONSTRAINT bot_command_aliases_alias_check CHECK (alias <> '')
);

CREATE INDEX bot_command_aliases_command_id_idx ON bot_command_aliases (command_id);

CREATE TABLE bot_processed_events (
    event_id VARCHAR(64) PRIMARY KEY,
    event_type VARCHAR(64) NOT NULL,
    result VARCHAR(32) NULL,
    user_id BIGINT NULL REFERENCES users (id) ON DELETE SET NULL,
    details JSONB NULL,
    processed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX bot_processed_events_processed_at_idx ON bot_processed_events (processed_at DESC);

CREATE TABLE bot_command_log (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    event_id VARCHAR(64) NULL,
    user_id BIGINT NULL REFERENCES users (id) ON DELETE SET NULL,
    username VARCHAR(50) NULL,
    command VARCHAR(32) NOT NULL,
    arguments TEXT NULL,
    response TEXT NULL,
    status VARCHAR(16) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT bot_command_log_status_check CHECK (status IN ('ok', 'ignored', 'cooldown', 'error'))
);

CREATE INDEX bot_command_log_created_at_idx ON bot_command_log (created_at DESC);

CREATE INDEX bot_command_log_user_id_idx ON bot_command_log (user_id, created_at DESC);

INSERT INTO bot_commands (command, is_builtin, cooldown_seconds, response_template) VALUES
    ('points', TRUE, 3, NULL),
    ('buy', TRUE, 3, NULL),
    ('open', TRUE, 3, NULL),
    ('stock', TRUE, 3, NULL),
    ('collection', TRUE, 3, NULL),
    ('top', TRUE, 5, NULL),
    ('commands', TRUE, 5, NULL),
    ('link', TRUE, 5, NULL);

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'punkty', id FROM bot_commands WHERE command = 'points';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'kup', id FROM bot_commands WHERE command = 'buy';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'otworz', id FROM bot_commands WHERE command = 'open';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'paczki', id FROM bot_commands WHERE command = 'stock';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'cards', id FROM bot_commands WHERE command = 'collection';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'kolekcja', id FROM bot_commands WHERE command = 'collection';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'karty', id FROM bot_commands WHERE command = 'collection';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'ranking', id FROM bot_commands WHERE command = 'top';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'help', id FROM bot_commands WHERE command = 'commands';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'pomoc', id FROM bot_commands WHERE command = 'commands';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'register', id FROM bot_commands WHERE command = 'link';

INSERT INTO bot_command_aliases (alias, command_id)
SELECT 'rejestracja', id FROM bot_commands WHERE command = 'link';
