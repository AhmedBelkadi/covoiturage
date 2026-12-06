# The database image carries its init script, so Compose needs no file mount from the host
# (Docker Desktop on Linux can only mount files that live under /home).
FROM mysql:8.4
COPY init.sql /docker-entrypoint-initdb.d/init.sql
