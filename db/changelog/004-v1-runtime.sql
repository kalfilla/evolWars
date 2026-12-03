-- Fields used by the later v1 screens but absent from the recovered dump.
ALTER TABLE legacy_v1.ew_users
    ADD COLUMN provincia varchar(50) NOT NULL DEFAULT '',
    ADD COLUMN telefono varchar(30) NOT NULL DEFAULT '',
    ADD COLUMN imagen varchar(255) NOT NULL DEFAULT '';

ALTER TABLE legacy_v1.ew_results
    ADD COLUMN squad varchar(20) NOT NULL DEFAULT '';
UPDATE legacy_v1.ew_results r SET squad = w.equipo
FROM legacy_v1.ew_war w WHERE w.id = r.id;

-- Historical totals do not tell us the scores of each half. Keep those unknown.
ALTER TABLE legacy_v1.ew_stats
    ADD COLUMN frags1 integer,
    ADD COLUMN frags2 integer,
    ADD COLUMN deaths1 integer,
    ADD COLUMN deaths2 integer;
