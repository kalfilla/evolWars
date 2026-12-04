ALTER TABLE legacy_v2.ew_masters ADD COLUMN type varchar(40);

UPDATE legacy_v2.ew_masters
SET type = CASE WHEN code IN ('country', 'region', 'province', 'town') THEN 'address' ELSE 'general' END;

ALTER TABLE legacy_v2.ew_masters ALTER COLUMN type SET NOT NULL;
ALTER TABLE legacy_v2.ew_masters ADD CONSTRAINT ew_masters_type_not_blank CHECK (length(trim(type)) > 0);
