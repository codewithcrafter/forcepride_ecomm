-- Migration v2: Add manifest_url to shipments
-- Uses existing database `forcepride`. Preserves all existing records.

ALTER TABLE shipments
    ADD COLUMN IF NOT EXISTS manifest_url VARCHAR(255) NOT NULL DEFAULT '' AFTER label_url;
