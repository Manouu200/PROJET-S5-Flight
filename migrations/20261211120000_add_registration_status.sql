ALTER TABLE USERS
    ADD COLUMN registration_status TEXT NOT NULL DEFAULT 'accepted'
    CHECK (registration_status IN ('pending', 'accepted', 'rejected'));
