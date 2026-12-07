ALTER TABLE bot_command_log
    ADD COLUMN reason VARCHAR(64),
    ADD COLUMN delivery_type VARCHAR(16),
    ADD COLUMN http_status SMALLINT;
