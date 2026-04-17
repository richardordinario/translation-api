# Translation Management Service

Laravel 13 API for managing localized translation strings with searchable tags, bearer-token authentication, and locale-specific JSON export for frontend clients.

## Requirements

- PHP 8.4+
- Composer 2.8+
- MySQL 8+

The project now defaults to MySQL for both local and Docker workflows.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Default local database settings:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `translation`
- Username: `translation`
- Password: `secret`

If you use a different local MySQL instance, update `.env` before running migrations.

The default seeded API user is:

- Email: `api@example.com`
- Password: `password`

## Docker setup

The repository includes a Docker stack for PHP-FPM, Nginx, MySQL, and phpMyAdmin.

```bash
docker compose up --build
```

The API will be available at `http://127.0.0.1:8000`.
phpMyAdmin will be available at `http://127.0.0.1:8080`.

Useful commands:

```bash
docker compose exec app php artisan test
docker compose exec app php artisan translations:seed-large 100000 --chunk=1000
docker compose down
```

The containers use these defaults:

- App: `translation-app`
- Nginx: `translation-nginx`
- MySQL: `translation-db`
- phpMyAdmin: `translation-phpmyadmin`
- Database: `translation`
- Database user: `translation`
- Database password: `secret`
- MySQL root password: `root`

## API flow

1. Exchange credentials for a bearer token:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"api@example.com","password":"password","device_name":"local-cli"}'
```

2. Use the returned token on protected routes:

```bash
curl http://127.0.0.1:8000/api/translations \
  -H "Authorization: Bearer YOUR_TOKEN"
```

3. Revoke the current token when done:

```bash
curl -X POST http://127.0.0.1:8000/api/logout \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Endpoints

- `POST /api/login`
- `POST /api/logout`
- `GET /api/locales`
- `POST /api/locales`
- `GET /api/locales/{id}`
- `PUT|PATCH /api/locales/{id}`
- `DELETE /api/locales/{id}`
- `GET /api/translations`
- `POST /api/translations`
- `GET /api/translations/{id}`
- `PUT|PATCH /api/translations/{id}`
- `GET /api/translations/export?locale=en`

## API documentation

OpenAPI documentation is available in two forms:

- Swagger UI: `http://127.0.0.1:8000/docs/api`
- Raw OpenAPI spec: `http://127.0.0.1:8000/docs/openapi.yaml`

The OpenAPI source file is versioned in [public/docs/openapi.yaml](/Users/richardordinario/pkb/Projects/digitalk/public/docs/openapi.yaml:1).

`GET /api/translations` supports:

- `key`
- `content`
- `locale`
- `tags[]`
- `per_page`

Example create payload:

```json
{
  "key": "checkout.button.pay_now",
  "translations": {
    "en": "Pay now",
    "fr": "Payer maintenant",
    "es": "Pagar ahora"
  },
  "tags": ["checkout", "web"]
}
```

## Data model

- `translations`: canonical translation keys
- `translation_texts`: localized content rows keyed by translation and locale
- `locales`: normalized locale registry for future language growth
- `tags` and `tag_translation`: contextual tagging
- `api_tokens`: hashed bearer tokens with expiry and last-used tracking

This schema keeps locale content normalized and queryable while preserving fast export by locale and targeted filtering by key, tag, or content.

## Large dataset generation

Populate a large dataset for scalability checks:

```bash
php artisan translations:seed-large 100000 --chunk=1000
```

Inside Docker:

```bash
docker compose exec app php artisan translations:seed-large 100000 --chunk=1000
```

The command creates 100k translation keys, attaches three locales (`en`, `fr`, `es`), and assigns contextual tags.

## Testing

```bash
php artisan test
./vendor/bin/pint
```

Current coverage focuses on:

- token login
- protected-route enforcement
- translation create, read, update
- search and locale export
- bulk seeding command
