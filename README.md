# UpDelta

UpDelta es un monitor personal de disponibilidad y cambios de contenido para APIs y sitios web, al estilo de UptimeRobot. Un monitor describe una URL, el método HTTP, el intervalo de comprobación y el código de estado esperado. Cada comprobación guarda si el servicio respondió, cuánto tardó y si el contenido cambió respecto a la última visita.

Este repositorio está en la **Fase 3**: API REST de monitores. El frontend de Vite (`http://localhost:5173`) puede llamar a `/api` gracias a CORS. Todavía no hay interfaz completa.

## Arquitectura

```
UpDelta/
├── backend/              API REST en PHP 8.3 + Laravel 13
├── frontend/             Esqueleto React + TypeScript + Vite (listo para la Fase 4)
├── docker-compose.yml    PostgreSQL 16 para desarrollo local
└── docker/postgres/      Script de inicio: crea la base de tests
```

Flujo de la Fase 2 y 3:

1. El scheduler ejecuta `monitors:dispatch-due` cada minuto.
2. El comando encola un `CheckMonitorJob` por cada monitor activo vencido.
3. `php artisan queue:work` lee la tabla `jobs` (`QUEUE_CONNECTION=database`) y ejecuta el job.
4. El job delega en `App\Services\MonitorChecker`, que hace HTTP, calcula SHA-256 y escribe `check_results`.

- **Backend**: API REST bajo `/api/monitors`. `POST /api/monitors/{monitor}/check` reutiliza `MonitorChecker`.
- **Frontend**: aplicación Vite mínima. CORS permite el origen `FRONTEND_URL` (por defecto `http://localhost:5173`). La UI completa llega en la Fase 4.
- **Base de datos**: PostgreSQL. Laravel lee solo variables estándar (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`). En local se usa Docker. Más adelante se puede apuntar a Supabase cambiando esas variables, sin tocar código: `DB_SSLMODE=require`.

Tablas:

- `monitors`: definición de cada URL vigilada.
- `check_results`: historial de comprobaciones, con borrado en cascada al eliminar el monitor.
- `jobs`: cola de Laravel en PostgreSQL.

Los jobs duplicados se evitan con `ShouldBeUnique` en `CheckMonitorJob` (un lock por `monitor_id`) y con `withoutOverlapping()` en el scheduler.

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

La primera vez, Docker crea la base `updelta` y la base de tests `updelta_testing`. Usuario: `updelta`. Contraseña: `secret`. Puerto: `5432`. El contenedor se llama `updelta-postgres`.

3. Prepara el backend:

```powershell
cd backend
copy .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

Comprueba que `.env` contiene `QUEUE_CONNECTION=database` y `FRONTEND_URL=http://localhost:5173`.

La API de desarrollo queda en `http://localhost:8000`. El health check de Laravel responde en `http://localhost:8000/up`. Los monitores se listan en `http://localhost:8000/api/monitors`.

4. En otra terminal, arranca el worker de la cola:

```powershell
cd backend
php artisan queue:work
```

5. En otra terminal, arranca el scheduler (o ejecuta el comando a mano):

```powershell
cd backend
php artisan schedule:work
```

```powershell
cd backend
php artisan monitors:dispatch-due
```

6. En otra terminal, arranca el frontend:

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

PHPUnit usa PostgreSQL y la base `updelta_testing`, definida en `backend/phpunit.xml`. Los tests cubren el esquema de la Fase 1, el motor de la Fase 2 y la API REST de la Fase 3: `Http::fake()`, `Queue::fake()` y `Carbon::setTestNow()`. No hacen peticiones reales a internet.

## Pasar a Supabase más adelante

1. Crea el proyecto en Supabase y copia host, base, usuario y contraseña.
2. En `backend/.env` cambia solo las variables `DB_*`.
3. Usa `DB_CONNECTION=pgsql` y `DB_SSLMODE=require`.
4. Ejecuta `php artisan migrate`.

No hace falta cambiar modelos, migraciones ni el driver de Laravel.

## Fase actual

Fase 3 completada: API REST de monitores, Form Requests, API Resources, historial paginado, check bajo demanda y CORS para Vite. La Fase 4 añadirá la interfaz.
