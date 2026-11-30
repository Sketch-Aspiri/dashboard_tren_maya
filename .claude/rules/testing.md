# Testing Rules — Dashboard Jefe de Zona

Testing rules for this project (Laravel 11 / PHP 8.3+), enforced by the
`code-writter`, `code-reviewer`, and `security-auditor` agents.

## Framework

- PHPUnit via `php artisan test`. Do not mix in Pest.
- `tests/Feature` for anything touching HTTP, auth, database or policies;
  `tests/Unit` only for pure logic; `tests/js` for browser modules
  (`node --test tests/js/*.test.js`).
- The database is **MySQL** (`dashboard_jefe_zona_test`, see `phpunit.xml`);
  SQLite does not work because of fulltext indexes. Without permission on that
  database, start a disposable `mysqld` and pass `DB_HOST`, `DB_PORT`,
  `DB_USERNAME`, `DB_PASSWORD`. Never point tests at a database with real data.
- View tests need `public/build` (`npm run build`).
- Fake external services (`Http::fake`, `Storage::fake`, the fakes in
  `tests/Fakes` and `tests/Concerns`): no test calls the SAT, a cloud provider,
  Google Sheets, the Claude API or another system of the ecosystem.

## TDD Workflow

1. **RED** — write a failing test for the behavior.
2. **GREEN** — write the minimal code to pass it.
3. **REFACTOR** — clean up with the suite green.

Never hand off code that hasn't been run. Aim for 80%+ coverage on new code; if
coverage tooling isn't available, say so instead of claiming a number.

## What Must Be Tested (per module)

- [ ] **Authorization** for every role: Jefe de Zona, Administrador, Edificio,
      Estación (own station vs. another station → 404) and Personal. Include
      accounts with and without the module's area when `AREAS_ESTRICTAS` is on.
- [ ] **Authentication / 2FA** — protected routes reject guests and users who
      haven't passed the challenge; deactivated accounts lose the session.
- [ ] **Validation** — each Form Request: missing, valid and boundary cases.
- [ ] **Mass-assignment safety** — extra fields are not persisted.
- [ ] **Audit logging** — create/update/delete leaves an `activitylog` entry.
- [ ] **Notifications** — events go through `AvisosEcosistema` and reach only
      the intended accounts.
- [ ] **Happy path** of the full flow, asserting persisted state.
- [ ] **Accessibility** — every new GET route is added to
      `AccesibilidadRutasTest` (reviewed, or listed as having no screen).

## Security-Sensitive Areas — Extra Coverage

- Login and 2FA (correct/wrong/expired code, session regeneration, rate limits).
- File uploads: disallowed type, oversized file, extension not trusted alone.
- Spreadsheet exports: formula injection.
- Bridge and SSO: bad signature, reused nonce, expired code, missing secret.
- No test asserts on or logs real secrets or real personal data.

## Naming and Structure

Arrange-Act-Assert; name tests `test_{actor}_{action}_{expected_outcome}`.

## Running Tests

```bash
php artisan test
php artisan test --filter=SolicitudInsumoTest
node --test tests/js/*.test.js
./vendor/bin/pint --test <changed files>
```

## Failure Triage

- Fix the implementation, not the test — unless the test asserts the wrong
  behavior, and then say so.
- Failures in tests you didn't touch: reproduce them on `origin/master` before
  blaming (or ignoring) them.
- Check isolation first for flaky failures (`RefreshDatabase`, frozen time).

## Before Marking a Feature Done

- [ ] Relevant tests pass.
- [ ] Checklist above covered or marked N/A with a reason.
- [ ] Reviewed by `code-reviewer`, and by `security-auditor` for auth, roles,
      input, uploads, bridge or infrastructure.
- [ ] Portal tutorial updated if the change is visible.
