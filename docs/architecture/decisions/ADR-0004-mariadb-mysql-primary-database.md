# ADR-0004: MariaDB / MySQL Primary Database & Redis Hot Layer

- **Date:** 2027-01-01
- **Status:** Accepted

## Context
JoypurHost operates a custom web panel hosting stack where MariaDB / MySQL is the standard relational database engine, and URL redirects require low-latency caching plus asynchronous click ingestion. Local Windows PHP 8.6 (Herd) ships with `pdo_mysql` and without the `phpredis` C extension.

## Decision
- Use **MariaDB / MySQL 8+** (`utf8mb4_unicode_ci`) as the primary relational database for local development and production.
- Use **Redis** via `predis/predis` for cache, queue, and session storage so local Windows development and Linux production share identical driver behavior without requiring the native `phpredis` extension (production may optionally switch `REDIS_CLIENT=phpredis` if installed).
- Use SQLite `:memory:` for fast unit/feature test runs locally, alongside MariaDB 11.4 + Redis 7 services in CI.

## Consequences
- Full compatibility with JoypurHost's custom web panel hosting infrastructure.
- Encrypted setting values are stored in `longText` rather than strict `JSON` columns to ensure MariaDB compatibility when ciphertext is written.
