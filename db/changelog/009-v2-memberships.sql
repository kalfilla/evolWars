INSERT INTO legacy_v2.ew_masters (code, label, type)
VALUES ('scope-role', 'Permisos de equipo y escuadra', 'permissions');

INSERT INTO legacy_v2.ew_master_data (master_code, code, label)
VALUES ('scope-role','member','Member'), ('scope-role','war-arranger','War arranger'),
       ('scope-role','admin','Admin'), ('scope-role','owner','Owner');

CREATE TABLE legacy_v2.ew_memberships (
    user_id integer NOT NULL REFERENCES legacy_v2.ew_users(users_id),
    team_id integer REFERENCES legacy_v2.ew_teams(teams_id),
    squad_id integer REFERENCES legacy_v2.ew_squads(squads_id),
    role_id integer NOT NULL REFERENCES legacy_v2.ew_master_data(id),
    CHECK (num_nonnulls(team_id, squad_id) = 1),
    UNIQUE NULLS NOT DISTINCT (user_id,team_id,squad_id)
);
CREATE INDEX ON legacy_v2.ew_memberships(team_id);
CREATE INDEX ON legacy_v2.ew_memberships(squad_id);

INSERT INTO legacy_v2.ew_memberships (user_id,squad_id,role_id)
SELECT u.users_id,s.squads_id,r.id FROM legacy_v2.ew_users u
JOIN legacy_v2.ew_squads s ON s.squads_id = u.users_squad
CROSS JOIN legacy_v2.ew_master_data r WHERE r.master_code = 'scope-role' AND r.code = 'member';

CREATE TABLE legacy_v2.ew_squad_events (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    squad_id integer NOT NULL REFERENCES legacy_v2.ew_squads(squads_id),
    title varchar(160) NOT NULL,
    starts_at timestamptz NOT NULL,
    created_by integer NOT NULL REFERENCES legacy_v2.ew_users(users_id)
);
CREATE TABLE legacy_v2.ew_event_responses (
    event_id integer NOT NULL REFERENCES legacy_v2.ew_squad_events(id),
    user_id integer NOT NULL REFERENCES legacy_v2.ew_users(users_id),
    confirmed boolean NOT NULL,
    PRIMARY KEY (event_id,user_id)
);

ALTER TABLE legacy_v2.ew_announcement_reads ADD COLUMN hidden_at timestamptz;
