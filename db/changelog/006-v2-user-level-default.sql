-- Level 0 is superadmin, 3 is administrator, and 5+ are regular users.
ALTER TABLE legacy_v2.ew_users ALTER COLUMN users_level SET DEFAULT 5;
