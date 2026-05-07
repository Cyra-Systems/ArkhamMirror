FROM pgvector/pgvector:pg15

COPY docker/postgres/init.sql /docker-entrypoint-initdb.d/00-init.sql
COPY docker/postgres/postgresql.conf.append /tmp/postgresql.conf.append
RUN printf "\ninclude_if_exists = '/etc/postgresql/postgresql.conf.local'\n" >> /usr/share/postgresql/postgresql.conf.sample

HEALTHCHECK --interval=10s --timeout=5s --start-period=20s --retries=5 \
    CMD pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB" || exit 1
