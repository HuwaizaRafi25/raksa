# RAKSA

RAKSA is an Indonesian-language geohazard awareness and preparedness web app. Its current product areas include a public monitoring dashboard, citizen and expert views, location-based hazard audits, fact-checking, preparedness education, and a digital preparedness passport. Do not assume every feature or data source is complete or production-ready.

## Before making changes

- Inspect the relevant routes, controllers, requests, services, models, views, frontend modules, and tests before editing. Follow existing project patterns and API/UI contracts.
- Use the installed skills when relevant: `infer-conventions` to learn local patterns, `laravel-best-practices` for Laravel/backend work, `testing-best-practices` for tests, and `tailwindcss-development` for styling. Do not copy skill content into this file or duplicate the skills.
- For broad improvement requests, audit first and propose focused, prioritized changes. Implement in small, testable slices rather than rewriting the whole application at once.
- Keep changes within the request. Do not change dependencies without approval.

## Stack and structure

- PHP `^8.5`, Laravel `^13.0`, Blade, Vite, Tailwind CSS 4, Alpine.js, and ES modules.
- Web routes are in `routes/web.php`; versioned API routes are in `routes/api.php` under `/api/v1/raksa`.
- Blade pages are in `resources/views/pages`; shared components are in `resources/views/components/raksa`; the main layout is `resources/views/layouts/app.blade.php`.
- Frontend feature modules are under `resources/js` (including `maps`, `dashboard`, `education`, `fact-check`, `onboarding`, and `passport`). MapLibre GL JS is used for maps.
- API controllers and request validation are under `app/Http/Controllers/Api/V1` and `app/Http/Requests`. Domain logic is grouped under `app/Services`; models, migrations, and seeders use the conventional Laravel directories.

## Product and quality requirements

- This app concerns public safety. Never invent hazard readings, forecasts, official advice, timestamps, or data sources. Preserve attribution and freshness information; distinguish mock/demo data from official or live data; surface uncertainty and upstream failures clearly.
- Keep public-facing Indonesian language clear and actionable. Do not present RAKSA as a replacement for official emergency authorities, and do not alter safety guidance without checking its source and context.
- Preserve responsive behavior, accessibility, the citizen/expert distinction, and the existing design system. Reuse existing Blade components and frontend modules before adding new abstractions or dependencies.
- Validate untrusted input at request boundaries, preserve response shapes expected by the frontend, and use the existing HTML sanitization service for untrusted HTML. Do not expose secrets or sensitive configuration in responses or logs.
- Add focused tests for changed behavior, especially API validation, error/failure paths, domain calculations, and safety-critical user-facing information. Existing example tests are only smoke tests.

## Development and verification

- Run PHP tests with `composer test` or `php artisan test`.
- Build frontend assets with `npm run build`; use `npm run dev` for Vite.
- `composer run dev` starts the Laravel server, queue listener, log tail, and Vite together.
- Run the narrowest relevant tests and build checks after changes. Report checks that could not be run; do not imply they passed.

## Secrets and deployment

- Never read, print, commit, or expose secrets from `.env`. Use `.env.example` only to understand configuration keys.
- Verify database configuration before any data-mutating command. Use an isolated local/test database; never run migrations or seeders against production or assume example settings are safe.
- The repository owner manages deployment to an Azure VPS. Do not deploy, alter production infrastructure/server configuration, manage production credentials, or add deployment automation unless explicitly asked. Ignore generic cloud-deployment suggestions that conflict with this boundary.
