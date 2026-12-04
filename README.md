<<<<<<< HEAD
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Pixel Memory access

- Guests can play without signing in; guest games are not saved.
- Registered users receive the player role. Administrators can access the admin dashboard.
- In existing installations, run `php artisan db:seed --class=RolePermissionSeeder` to configure the roles and convert instructor accounts to players. Existing instructor accounts and game data are retained, but their instructor role is removed.

The role seeder creates development demo accounts with weak default passwords if those accounts do not exist. Do not use those accounts or their passwords in production.

Administrators can manage users, decks, and card pairs from the admin dashboard. To make uploaded card images publicly accessible, run `php artisan storage:link`. Uploaded images are retained for reuse when a card is changed or deleted. Decks with saved games or assignments cannot be deleted; deactivate them instead.

The admin dashboard reports all saved games; each player's dashboard reports only their own saved games. The seven-day chart includes a data table. Newly completed games record their actual duration; earlier records may contain the old fixed duration.

The interface supports English and Arabic, with right-to-left layout for Arabic. Language preferences are saved in the session for guests and in the account for signed-in users. Card labels and deck names are administrator-provided content and are not translated automatically. Game cards support keyboard activation, screen-reader labels, and reduced-motion preferences.

## Desktop client and API

Start the Laravel application, then run `npm install` and `npm start` in `desktop-client`. In the desktop app, enter the Laravel server URL and sign in with a player or administrator account. Select a deck, play, save a completed score, and view the 20 most recent saved games. The app runs from source; an installer is not yet provided. Use HTTPS for remote servers; HTTP is accepted only for localhost. Tokens are held in memory while the app runs and expire after 30 days; signing out revokes the current token.

The API uses `POST /api/login` with `email`, `password`, and `device_name` to issue a Sanctum bearer token. Authenticated endpoints are `GET /api/decks`, `GET /api/decks/{id}/cards`, `GET /api/sessions` (paginated personal history), `POST /api/sessions` (deck_id, score, moves, duration_seconds), and `POST /api/logout`. Failed logins are rate-limited. Clients should send `Accept: application/json` and `Authorization: Bearer <token>` on authenticated requests.

## Application MCP server

An MCP client can connect to the streamable HTTP endpoint `/mcp/pixel-memory` using a Sanctum bearer token obtained from `/api/login`. Configure the client to send `Authorization: Bearer <token>` and use HTTPS outside localhost. The endpoint accepts administrator and player accounts and is rate-limited. Tokens can be revoked using `/api/logout`.

The read-only tools `list-playable-decks` and `list-my-game-sessions` list playable decks and the authenticated account's saved games respectively. The latter returns up to 20 games per page (the first page by default), even for administrators; it never exposes other users' histories. A `page` query parameter on the endpoint selects another page. Laravel Boost is a separate development tool, not this application server. This endpoint uses bearer tokens, not OAuth discovery.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
=======
# CS383_Final_project
>>>>>>> 110c871cdcb81e1b01cb74c287d792b573aa14d5
