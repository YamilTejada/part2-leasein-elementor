# Elementor Custom Contact Form

[![HTML5](https://img.shields.io/badge/HTML-5-E34F26?logo=html5&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS](https://img.shields.io/badge/CSS-Styles-663399?logo=css&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Apache](https://img.shields.io/badge/Apache-HTTP_Server-D22128?logo=apache&logoColor=white)](https://httpd.apache.org/)
[![Docker Compose](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](https://docs.docker.com/compose/)


A responsive contact form that simulates a custom Elementor block. Visitors enter their name, email, and message. The PHP endpoint validates the submission and saves it to MySQL. The interface is in Spanish.

## Live Demo

[https://part2-leasein-elementor-production.up.railway.app/](https://part2-leasein-elementor-production.up.railway.app/)

The PHP application and MySQL database are hosted on Railway. To try the demo, submit the form with sample data. A successful submission displays “Gracias por contactarnos” after the contact is saved.

## Run with Docker

Start Docker Desktop with Docker Compose v2. From the project root, run:

```powershell
docker compose up -d --build --wait
```

Open [http://localhost:8080/](http://localhost:8080/). Apache serves `public/`, and MySQL imports `database/schema.sql` the first time it initializes the named volume.

Use `docker compose logs web db` to inspect startup or request errors. Run `docker compose down` to stop the stack and keep the saved contacts.

## Run with local PHP and MySQL

1. Install PHP 8.2 with the `pdo_mysql` extension and start a local MySQL server.
2. Create the `elementor_form_db` database using `utf8mb4_unicode_ci`, then import [database/schema.sql](database/schema.sql) into it.
3. Copy `.env.example` to `.env` and set the database host, port, name, user, and password for your local MySQL instance.
4. From the project root, start the PHP development server:

   ```powershell
   php -S 127.0.0.1:8000 -t public
   ```

5. Open [http://127.0.0.1:8000/](http://127.0.0.1:8000/).

If you use XAMPP or Laragon, you can serve the app through Apache instead. Set the virtual host's document root to `public/` and keep the project root outside any other document root.

## Configuration

| Variables | Purpose |
| --- | --- |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` | PHP database connection. Compose supplies local defaults. |
| `ALLOWED_ORIGINS` | Comma-separated list of allowed WordPress origins for cross-origin embeds. |
| `APP_DEBUG` | Includes diagnostic details in PHP API errors when set to `true`. Use `false` on a public deployment. |

Use [.env.example](.env.example) as a template and keep the actual `.env` file private.

## API example

`POST /api/save_contact.php` accepts JSON or URL-encoded form data. This PowerShell example uses the default Docker port:

```powershell
$body = @{
    nombre = 'Ana García'
    email = 'ana@example.com'
    mensaje = 'Quisiera información sobre sus servicios.'
} | ConvertTo-Json

Invoke-RestMethod -Uri 'http://localhost:8080/api/save_contact.php' `
    -Method Post -ContentType 'application/json; charset=utf-8' `
    -Headers @{ Accept = 'application/json' } -Body $body
```

A successful JSON submission returns HTTP `201` with the new contact's ID:

```json
{
  "ok": true,
  "message": "Gracias por contactarnos",
  "id": 1
}
```

The API returns `400` for a malformed body or a JSON value other than an object, `405` for unsupported methods, `422` with errors keyed by field name for invalid input, and `500` when the server cannot save the record.

## Verify the form

1. Click **Enviar** with the fields empty. Check that each invalid field has a red border and a Spanish error message. Try an invalid email and check that it is rejected.
2. Start typing in **Mensaje**. Confirm that the floating hint says **No compartas datos sensibles**. Check the form at desktop and mobile widths.
3. Enter valid values using `ana@example.com` as the email. Click **Enviar** and confirm that **Gracias por contactarnos** appears.
4. With Docker, connect to MySQL using `docker compose exec db mysql -u app_user -p elementor_form_db`. Enter the local password from `docker-compose.yml` when prompted, then check the saved row:

   ```sql
   SELECT id, nombre, email, mensaje, fecha_envio
   FROM contactos
   WHERE email = 'ana@example.com'
   ORDER BY id DESC
   LIMIT 1;
   ```

## Deploy and embed in Elementor

1. Deploy the app to a PHP host and serve `public/` over HTTPS. Set the database variables and `APP_DEBUG=false`.
2. Import [database/schema.sql](database/schema.sql) into the deployed MySQL database. Open the public form URL and confirm a test submission.
3. To embed the form, replace every instance of `https://your-api-domain.com` in [public/elementor-snippet.html](public/elementor-snippet.html) with the base URL where the app is hosted. Paste the fragment into one **HTML widget** per Elementor page.
4. If WordPress and the app use different origins, set `ALLOWED_ORIGINS` on the PHP host to the WordPress origin, such as `https://www.example.com`. Include the scheme and host, with no path or trailing slash.

## Project structure

```text
public/
├── .htaccess                    # Apache rules for public resources
├── index.html                   # Standalone preview
├── elementor-snippet.html       # Elementor HTML widget markup
├── assets/
│   ├── scripts/app.js           # Validation, floating hint, and submission
│   └── styles/styles.css         # Responsive layout and form states
└── api/save_contact.php          # Public submission endpoint
src/php/
├── config.php                   # Environment and database connection
└── helpers.php                  # Request and field validation helpers
database/schema.sql              # contactos table
Dockerfile
docker-compose.yml
```

The form sends JSON to the PHP endpoint. PHP validates the input again and inserts the record through a prepared PDO statement. MySQL assigns `id` and `fecha_envio`. Code and comments use English. The form text and the field names shared by the API and database follow the Spanish assignment.
