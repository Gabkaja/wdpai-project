ALTER TABLE pack_settings ADD COLUMN point_spend_order VARCHAR(12) NOT NULL DEFAULT 'kick_first';

ALTER TABLE pack_settings ADD CONSTRAINT pack_settings_point_spend_order_check CHECK (point_spend_order IN ('kick_first', 'site_first'));

ALTER TABLE pack_purchases ADD COLUMN kick_points_spent INTEGER NOT NULL DEFAULT 0;

ALTER TABLE pack_purchases ADD COLUMN site_points_spent INTEGER NOT NULL DEFAULT 0;

ALTER TABLE pack_purchases ADD CONSTRAINT pack_purchases_kick_points_spent_check CHECK (kick_points_spent >= 0);

ALTER TABLE pack_purchases ADD CONSTRAINT pack_purchases_site_points_spent_check CHECK (site_points_spent >= 0);

UPDATE pack_purchases SET site_points_spent = points_spent;

CREATE TABLE point_transactions (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    pool VARCHAR(8) NOT NULL,
    delta INTEGER NOT NULL,
    balance_after INTEGER NOT NULL,
    source VARCHAR(20) NOT NULL,
    reference_id BIGINT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT point_transactions_pool_check CHECK (pool IN ('site', 'kick')),
    CONSTRAINT point_transactions_delta_check CHECK (delta <> 0),
    CONSTRAINT point_transactions_balance_after_check CHECK (balance_after >= 0),
    CONSTRAINT point_transactions_source_check CHECK (source IN ('chat', 'purchase', 'admin', 'import', 'refund'))
);

CREATE INDEX point_transactions_user_id_idx ON point_transactions (user_id, created_at DESC);

CREATE UNIQUE INDEX point_transactions_chat_idempotency_idx ON point_transactions (user_id, reference_id) WHERE source = 'chat';
