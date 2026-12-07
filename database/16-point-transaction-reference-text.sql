ALTER TABLE point_transactions ALTER COLUMN reference_id TYPE VARCHAR(64) USING reference_id::TEXT;
