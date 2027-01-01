# ADR-0002: Workspace-Scoped Single-Database Tenancy

- **Date:** 2027-01-01
- **Status:** Accepted

## Context
The platform supports individual users as well as collaborative Teams (Phase 3), custom domains, and global short-link lookup on shared system domains. Multi-database tenancy (e.g., `stancl/tenancy`) adds heavy connection-switching overhead on the redirect hot path and complicates cross-tenant shared domain resolution and global admin analytics.

## Decision
Use a **single-database, workspace-scoped tenancy model** (`workspace_id` on all tenant-owned tables, introduced in Phase 3). Every user receives a default personal workspace; team invitations grant scoped roles (`owner`, `admin`, `editor`, `viewer`). Workspace context is always resolved server-side from the authenticated session or Sanctum API token and enforced via Eloquent global scopes and Laravel Policies.

## Consequences
- Fast single-connection redirect lookups and straightforward global analytics/billing queries.
- Strict tenant isolation must be verified by dedicated cross-workspace authorization tests in Phase 3 and beyond.
