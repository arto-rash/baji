# Baji

Girls' and women's health guide, consultants and a delivered shop. Azerbaijani, Russian, English.
Freemium: Free, Plus (5 ₼), Pro (14 ₼). Plan rules live in `backend/config/baji.php`.

- `backend/`: Laravel 13 API with Sanctum. Library content is in `database/content/*.json`.
- `frontend/`: Next.js 16. The browser only talks to `app/api/[...path]`, which keeps the token in an httpOnly cookie.
- `deploy/deploy.sh`: ships both to the fermachi box. `deploy/enable-domain.sh` adds the domain to the cert.

Local: `cd backend && php artisan migrate:fresh --seed && php artisan serve`, then
`cd frontend && API_URL=http://127.0.0.1:8000 npm run dev`.

Never add `laravel-lang/*` packages: their tags were rewritten with a backdoor in May 2026. `deploy.sh` refuses them.
