# Deployment (Railway / Render)

This app is a plain PHP + MySQL site (PDO). It supports configurable settings via environment variables.

## Environment variables

- `APP_BASE_PATH`
  - Use `""` (empty) when deployed at the site root.
  - Use `"/online-voting"` only if you have a reverse-proxy mapping the app under that subpath.
- `DB_HOST`
- `DB_PORT` (optional, default `3306`)
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

## Demo credentials

If you imported the default schema (see `sql/schema.sql`), these accounts exist:

- Admin: `demo_admin` / `demo1234`
- Officer: `demo_officer` / `demo1234`
- Student: `demo_student` / `demo1234`

## Local Docker (recommended for demo testing)

1. Start the app + MySQL:
   - `docker compose up --build`
2. Open:
   - http://localhost:8080

Notes:
- The MySQL container auto-imports `sql/schema.sql` on first start.
- `docker-compose.yml` sets `APP_BASE_PATH` to empty so URLs work at root.

## Importing schema on managed MySQL

Many hosted/managed MySQL services already create the database for you and may block `CREATE DATABASE` / `USE`.
In that case, import:
- `sql/schema_hosted.sql`

For Docker local dev, keep using:
- `sql/schema.sql`

## Railway (Docker)

1. Push this repo to GitHub.
2. In Railway: New Project → Deploy from GitHub Repo.
3. Add a MySQL database (Railway plugin).
4. Set service variables for the web service:
   - `APP_BASE_PATH` = `` (empty)
   - `DB_HOST` = host from Railway MySQL
   - `DB_PORT` = port from Railway MySQL
   - `DB_NAME` = database name
   - `DB_USER` = username
   - `DB_PASS` = password

5. Import schema:
   - Use Railway’s DB tools (or connect via any MySQL client) and run `sql/schema.sql`.

## Render (Docker)

1. Create a new **Web Service** from your Git repo.
2. Choose **Docker** and keep the default Dockerfile.
3. Set environment variables (same list as above).
4. Create/provide a MySQL database and import `sql/schema.sql`.

## Subpath hosting ("/online-voting")

Most container hosts serve your app at the root of the service.
If you really need the app under `/online-voting`, you typically must put it behind a reverse proxy that maps that subpath to this container. In that case set:
- `APP_BASE_PATH=/online-voting`
