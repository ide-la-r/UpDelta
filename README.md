# UpDelta

UpDelta es un monitor personal de disponibilidad y cambios de contenido para APIs y sitios web, al estilo de UptimeRobot. Un monitor describe una URL, el método HTTP, el intervalo de comprobación y el código de estado esperado. Cada comprobación guarda si el servicio respondió, cuánto tardó y si el contenido cambió respecto a la última visita.

Este repositorio está en la **Fase 1**: cimientos del proyecto y modelo de datos. Todavía no hay workers, colas, scheduler ni interfaz completa.

## Arquitectura

```
UpDelta/
├── backend/              API REST en PHP 8.3 + Laravel 13
├── frontend/             Esqueleto React + TypeScript + Vite (listo para la Fase 4)
├── docker-compose.yml    PostgreSQL 16 para desarrollo local
└── docker/postgres/      Script de inicio: crea la base de tests
```

- **Backend**: Laravel expone rutas web y deja preparado el prefijo `/api`. En esta fase el trabajo real es el esquema PostgreSQL y los modelos Eloquent `Monitor` y `CheckResult`.
- **Frontend**: aplicación Vite mínima. No consume todavía la API.
- **Base de datos**: PostgreSQL. Laravel lee solo variables estándar (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`). En local se usa Docker. Más adelante se puede apuntar a Supabase cambiando esas variables, sin tocar código: `DB_SSLMODE=require`.

Tablas de la Fase 1:

- `monitors`: definición de cada URL vigilada.
- `check_results`: historial de comprobaciones, con borrado en cascada al eliminar el monitor.

## Requisitos

- PHP 8.3 o superior, con extensiones `pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`
- Composer 2
- Node.js 20 o superior y npm
- Docker Desktop (incluye `docker compose`)

En Windows, abre PowerShell y comprueba las herramientas con estos comandos exactos:

```powershell
php -v
composer -V
node -v
npm -v
docker --version
```

## Cómo ejecutarlo en local (Windows)

1. Clona el repositorio y entra en la carpeta:

```powershell
git clone https://github.com/ide-la-r/UpDelta.git
cd UpDelta
```

2. Arranca PostgreSQL 16:

```powershell
docker compose up -d
```

La primera vez, Docker crea la base `updelta` y la base de tests `updelta_testing`. Usuario: `updelta`. Contraseña: `secret`. Puerto: `5432`.

3. Prepara el backend:

```powershell
cd backend
copy .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

La API de desarrollo queda en `http://localhost:8000`. El health check de Laravel responde en `http://localhost:8000/up`.

4. En otra terminal, arranca el frontend:

```powershell
cd frontend
npm install
npm run dev
```

Vite sirve el esqueleto en `http://localhost:5173`.

## Tests

Con PostgreSQL en marcha:

```powershell
cd backend
php artisan test
```

PHPUnit usa PostgreSQL y la base `updelta_testing`, definida en `backend/phpunit.xml`. Los tests cubren migraciones, índices, valores por defecto, factorías y las relaciones `Monitor::checkResults()` / `CheckResult::monitor()`.

## Pasar a Supabase más adelante

1. Crea el proyecto en Supabase y copia host, base, usuario y contraseña.
2. En `backend/.env` cambia solo las variables `DB_*`.
3. Usa `DB_CONNECTION=pgsql` y `DB_SSLMODE=require`.
4. Ejecuta `php artisan migrate`.

No hace falta cambiar modelos, migraciones ni el driver de Laravel.

## Fase actual

Fase 1 completada: estructura del repo, Docker, migraciones, modelos, factorías y tests. Las fases siguientes añadirán el motor de comprobaciones, la API REST y la interfaz.
