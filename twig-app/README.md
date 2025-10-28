# TicketApp (Twig/PHP)

This is a minimal Twig + PHP implementation of TicketApp.

Requirements

- PHP 8+
- Composer

Setup

1. Install dependencies with Composer:

```powershell
cd twig-app
composer install
```

2. Run the built-in PHP server for local testing:

```powershell
cd twig-app/public
php -S localhost:8000
```

Open http://localhost:8000

Notes

- Auth: server-side PHP session is used. After successful login/signup the server sets a small script to write `ticketapp_session` into browser `localStorage` (so the client-side token key requirement is fulfilled).
- Tickets: stored in `data/tickets.json` (simple JSON file). This project is intentionally minimal — do not use it in production.
- Example user: any email/password will sign in (mock auth). Example: `user@example.com` / `password`.
