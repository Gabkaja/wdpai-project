CREATE TABLE login_attempts (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email TEXT NOT NULL,
    ip TEXT NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT login_attempts_email_check CHECK (length(email) > 0),
    CONSTRAINT login_attempts_ip_check CHECK (length(ip) > 0)
);

CREATE INDEX login_attempts_email_ip_attempted_at_idx ON login_attempts (email, ip, attempted_at DESC);

CREATE INDEX login_attempts_attempted_at_idx ON login_attempts (attempted_at);
