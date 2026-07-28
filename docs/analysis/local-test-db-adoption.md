# Local Test Database Adoption Record

## Goal

Adopt legacy project data from `E:\fudong\online-code\super_eggshell.sql` into the local new-architecture database and make later three-end testing use the imported new database as the default integration source.

## Local database roles

- Legacy local DB: `super_eggshell`
- New local integration DB: `supereggshell_new_test`

Rules:

1. Keep `super_eggshell` as legacy read source.
2. Run Laravel new-schema tables in `supereggshell_new_test`.
3. Rebuild and reimport `supereggshell_new_test` whenever you need a fresh integration baseline.

## Files

- Import script: [backend/tools/import-local-legacy-to-new-test.ps1](/E:/fudong/online-code/supereggshell-new/backend/tools/import-local-legacy-to-new-test.ps1)
- Local serve script: [backend/tools/serve-test-local-db.ps1](/E:/fudong/online-code/supereggshell-new/backend/tools/serve-test-local-db.ps1)
- Local env template: [backend/.env.test-local-db.example](/E:/fudong/online-code/supereggshell-new/backend/.env.test-local-db.example)

## Default import command

```powershell
cd E:\fudong\online-code\supereggshell-new\backend
powershell -ExecutionPolicy Bypass -File .\tools\import-local-legacy-to-new-test.ps1
```

## Default local backend command

```powershell
cd E:\fudong\online-code\supereggshell-new\backend
powershell -ExecutionPolicy Bypass -File .\tools\serve-test-local-db.ps1
```

## Three-end local integration rule

Keep the frontend apps on their `.env.test` proxy path and point the local proxy to the Laravel backend started by `serve-test-local-db.ps1`.

Recommended local chain:

- Frontends -> `http://127.0.0.1:8001`
- Local Laravel backend -> `http://127.0.0.1:8012`
- New integration DB -> `supereggshell_new_test`

## Practical conclusion

For later integration and smoke checks, treat `supereggshell_new_test` as the local source of truth for the new architecture.
