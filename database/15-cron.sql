CREATE TABLE cron_runs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    task VARCHAR(32) NOT NULL,
    status VARCHAR(16) NOT NULL,
    started_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at TIMESTAMPTZ NULL,
    details JSONB NULL,
    error TEXT NULL,
    CONSTRAINT cron_runs_status_check CHECK (status IN ('running', 'ok', 'skipped', 'error'))
);

CREATE INDEX cron_runs_task_idx ON cron_runs (task, started_at DESC);

CREATE INDEX cron_runs_started_at_idx ON cron_runs (started_at DESC);
