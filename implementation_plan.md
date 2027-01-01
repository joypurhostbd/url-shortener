# Implementation Plan: Universal Git Management Integration (`modules/System` Extension) + CI Upgrade

> Mirror of the Antigravity implementation plan artifact for repository tracking.

## 1. Objective
- **User request:** Deeply analyze `https://github.com/maccpro/universal-git-management` and integrate Git-based deployment, updates, and rollback into `D:\url-shortener` while maintaining zero duplicate code, Laravel Modular Monolith boundaries, SOLID principles, and production security.
- **Desired behavior:** Incrementally extend `modules/System` (preserving the existing Ed25519 Signed ZIP Updater) with a hardened Git Deployment Engine supporting both `in_place` (safe fast-forward) and `atomic_symlink` (`releases/` + `shared/` + atomic `current` switch) strategies, 1-click rollback, Ed25519 SSH deploy key management, fail-closed GitHub/GitLab push webhooks, CLI commands, and a `super-admin`-only Filament 5 `/admin/git-deployments` page, plus upgrading `.github/workflows/ci.yml`.

## 2. Key Findings from `maccpro/universal-git-management`
- Standalone multi-server PaaS (Laravel + Next.js + `engine/` + `adapters/` + `agent/` + `protocol/`), Apache-2.0, not packaged as a reusable Composer library.
- Upstream code has unauthenticated API routes, fail-open webhooks when secret is empty, unguarded git arguments, and incomplete `storage/` symlink handling — all of which are fixed cleanly in our Modular Monolith adaptation inside `modules/System`.

## 3. Scope
### In scope
- Upgrade `.github/workflows/ci.yml`, `composer.json` (`--memory-limit=1G`), `.env.example`, and `bootstrap/app.php` (CSRF exempt `webhooks/system/*`).
- Extend `modules/System`:
  - Migration: `system_git_deployments`, `system_git_deployment_steps`.
  - Enums: `DeploymentStatus`, `StepStatus`, `DeploymentTrigger`, `GitDeployStrategy`.
  - Contracts: `ProcessRunner`, `GitEngine`, `GitDeploymentStrategy`.
  - Services: `SymfonyProcessRunner`, `ProcessGitEngine`, `DeploymentStateMachine`, `LaravelPipelineAdapter`, `InPlaceGitStrategy`, `AtomicSymlinkStrategy`, `SshDeployKeyGenerator`, `GitSettings`, `GitDeploymentOrchestrator` (sharing `Cache::lock('system:update:lock', 900)`).
  - Actions & Job: `TriggerGitDeploymentAction`, `RollbackGitDeploymentAction`, `RunGitDeploymentJob`.
  - Webhook: `POST /webhooks/system/git/{provider}` (`github` | `gitlab`, fail-closed HMAC-SHA256 / token).
  - Filament 5 `super-admin`-only `/admin/git-deployments` (`GitDeploymentsPage` with live step polling, deploy key generator, and 1-click rollback).
  - CLI: `system:git-status`, `system:git-deploy`, `system:git-rollback`.
  - Pest tests (real temp Git repo tests + webhook/RBAC tests) & docs update.

### Out of scope
- Multi-server external PaaS tables (`servers`, `projects`) or Next.js frontend.
- Removing the existing Ed25519 Signed ZIP Updater.

## 4. Verification Plan
- `php artisan migrate:fresh --seed --no-interaction`
- `vendor\bin\pint --test`
- `composer analyse` (Larastan Level 7, 0 errors across `app/` & all 20 modules)
- `npm run build`
- `php artisan test` (all existing 134 + new Git deployment/webhook/RBAC/Arch tests)
- Independent EGM plugin audit (`egm-design` + `egm-codebase-details`)

## 5. Approval
- **Plan status:** Approved (2027-01-01 — user approved with EGM plugin audit)
