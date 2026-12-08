-- Local PostgreSQL initialization ONLY (not used by Render/Neon production).
-- Creates the dedicated read-only role for the AI Text-to-SQL chatbot and an isolated test DB.
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'medifin_ai_ro') THEN
        CREATE ROLE medifin_ai_ro LOGIN PASSWORD 'medifin_ai_ro_local_change_me';
    END IF;
END
$$;

REVOKE ALL ON DATABASE medifin FROM medifin_ai_ro;
GRANT CONNECT ON DATABASE medifin TO medifin_ai_ro;
REVOKE ALL ON SCHEMA public FROM medifin_ai_ro;
GRANT USAGE ON SCHEMA public TO medifin_ai_ro;
ALTER ROLE medifin_ai_ro SET default_transaction_read_only = on;
ALTER ROLE medifin_ai_ro SET statement_timeout = '3000ms';

CREATE DATABASE medifin_test OWNER medifin;
GRANT CONNECT ON DATABASE medifin_test TO medifin_ai_ro;
