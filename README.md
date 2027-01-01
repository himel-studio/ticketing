# Ticketing — Sistema de Soporte Técnico

[![CI](https://github.com/himel-studio/ticketing/actions/workflows/ci.yml/badge.svg)](https://github.com/himel-studio/ticketing/actions/workflows/ci.yml)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Angular 22](https://img.shields.io/badge/Angular-22-0F0F11?logo=angular&logoColor=white)](https://angular.dev/)
[![PostgreSQL 17](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-0891B2?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Docker Compose](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](https://docs.docker.com/compose/)

Aplicación web full-stack de gestión de tickets de soporte técnico construida con **Laravel 13 (API REST)**, **PostgreSQL 17**, **Angular 22 (Signal Forms + Tailwind CSS v4)** y **Docker Compose**.

Incluye autenticación por tokens Bearer con Laravel Sanctum, control de acceso basado en 3 roles (`user`, `agent`, `admin`), flujo de estados de incidencias, asignación de agentes, comentarios públicos y notas internas para el equipo de soporte.

---

## Capturas

### Listado de tickets y filtros
![Listado de tickets](docs/screenshots/tickets.png)

### Detalle del ticket, asignación y comentarios (con notas internas)
![Detalle del ticket](docs/screenshots/ticket-detail.png)

### Panel de gestión de usuarios (solo `admin`)
![Gestión de usuarios](docs/screenshots/users.png)

### Inicio de sesión
![Inicio de sesión](docs/screenshots/login.png)

### Versión móvil

| Listado de tickets | Detalle del ticket |
| --- | --- |
| ![Listado de tickets en móvil](docs/screenshots/tickets-mobile.png) | ![Detalle del ticket en móvil](docs/screenshots/ticket-detail-mobile.png) |

| Gestión de usuarios | Inicio de sesión |
| --- | --- |
| ![Gestión de usuarios en móvil](docs/screenshots/users-mobile.png) | ![Inicio de sesión en móvil](docs/screenshots/login-mobile.png) |

---

## Stack técnico

| Capa | Tecnología |
| --- | --- |
| **Backend** | PHP 8.4, Laravel 13, Laravel Sanctum, Eloquent ORM |
| **Base de datos** | PostgreSQL 17 |
| **Frontend** | Angular 22 (Standalone, Signals, Signal Forms, Lazy Routes), TypeScript 6, Tailwind CSS v4 |
| **Contenedores** | Docker & Docker Compose (OPcache CLI, volúmenes dedicados para `vendor` y `node_modules`) |

---

## Roles y permisos

No existe registro público: el administrador gestiona el alta y los roles de las cuentas.

| Capacidad | `user` | `agent` | `admin` |
| --- | :---: | :---: | :---: |
| Abrir tickets | Sí | Sí | Sí |
| Ver tickets | Solo los propios | Todos | Todos |
| Editar título / descripción / prioridad | Propios en estado `open` | Todos | Todos |
| Cambiar estado y asignar agente | No | Sí | Sí |
| Eliminar tickets | No | No | Sí |
| Comentarios públicos | Propios (si no está `closed`) | Todos | Todos |
| Notas internas (`is_internal`) | No (ocultas) | Ver y crear | Ver y crear |
| Gestión de usuarios (`/api/users`) | No | No | Sí |

---

## Estructura del proyecto

```text
ticketing/
├── docker-compose.yml
├── Dockerfile
├── api/
│   ├── app/
│   │   ├── Enums/              UserRole, TicketStatus, TicketPriority
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   ├── Middleware/     EnsureUserHasRole
│   │   │   ├── Requests/
│   │   │   └── Resources/
│   │   ├── Models/             User, Ticket, TicketComment
│   │   └── Policies/           TicketPolicy
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/            DatabaseSeeder, DemoSeeder
│   └── routes/api.php
└── web/
    └── src/
        ├── environments/
        └── app/
            ├── core/           models, services, interceptors, guards
            ├── features/       auth, tickets, users
            └── layout/         shell
```

---

## Puesta en marcha con Docker

### Requisitos

- Docker Desktop / Docker Engine con Docker Compose v2

### 1. Prepara las variables de entorno de la API

```bash
cp api/.env.example api/.env
```

### 2. Construye los servicios e instala dependencias

```bash
docker compose build api
docker compose run --rm api composer install
docker compose run --rm web npm install
```

### 3. Levanta PostgreSQL, Laravel y Angular

```bash
docker compose up -d
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate --seed
```

> [!NOTE]
> La aplicación queda disponible en:
> - **Frontend Angular:** `http://localhost:4200`
> - **API Laravel:** `http://localhost:8000/api`

### Cuentas de demostración

El seeder crea 3 cuentas fijas (todas con contraseña `password`) junto con usuarios, 35 tickets y comentarios de ejemplo:

| Rol | Email | Contraseña |
| --- | --- | --- |
| `admin` | `admin@ticketing.com` | `password` |
| `agent` | `agent@ticketing.com` | `password` |
| `user` | `user@ticketing.com` | `password` |

> [!TIP]
> Para regenerar la base de datos de ejemplo desde cero en cualquier momento:
> ```bash
> docker compose exec api php artisan migrate:fresh --seed
> ```

---

## Endpoints principales de la API

Todas las rutas privadas requieren la cabecera `Authorization: Bearer <token>` y `Accept: application/json`.

Los tokens Bearer caducan a los 480 minutos (8 horas) desde su emisión. Puedes configurar el plazo en minutos mediante `SANCTUM_TOKEN_EXPIRATION`.

La API limita las peticiones autenticadas a 120/min por cuenta y las operaciones de escritura a 30/min por cuenta. El login tiene límites por IP, cuenta y global; Nginx limita el tráfico agregado hacia la API antes de llegar al backend.

| Método | Ruta | Acceso | Descripción |
| --- | --- | --- | --- |
| `POST` | `/api/auth/login` | Público (10/min por IP) | Inicia sesión y devuelve token Bearer + usuario |
| `GET` | `/api/auth/me` | Autenticado | Devuelve el perfil del usuario actual |
| `POST` | `/api/auth/logout` | Autenticado | Revoca el token actual |
| `GET` | `/api/tickets` | Autenticado | Lista paginada con filtros `status`, `priority`, `assigned_to`, `search` |
| `POST` | `/api/tickets` | Autenticado | Crea un ticket en estado `open` |
| `GET` | `/api/tickets/{ticket}` | Policy (`view`) | Detalle de un ticket |
| `PATCH` | `/api/tickets/{ticket}` | Policy (`update`) | Edita contenido, estado (actualiza `resolved_at`) o asignación |
| `DELETE` | `/api/tickets/{ticket}` | `admin` | Elimina un ticket |
| `GET` | `/api/tickets/{ticket}/comments` | Policy (`view`) | Lista comentarios (oculta notas internas a `user`) |
| `POST` | `/api/tickets/{ticket}/comments` | Policy (`view`) | Añade comentario público o nota interna (`agent`/`admin`) |
| `GET` | `/api/agents` | `admin`, `agent` | Lista personal asignable para tickets |
| `GET` / `POST` | `/api/users` | `admin` | Lista (con filtro `?role=`) y crea usuarios |
| `GET` / `PATCH` / `DELETE` | `/api/users/{user}` | `admin` | Consulta, edita o elimina usuarios (bloquea autoborrado) |

---

## Comandos útiles de desarrollo

```bash
docker compose ps
docker compose logs -f api web
docker compose exec api php artisan test
docker compose exec web npm test -- --watch=false
docker compose exec web npm run build
```

---

## Despliegue en producción (Docker)

El repositorio incluye imágenes multi-stage optimizadas para producción:

- **`api/Dockerfile.prod`**: FrankenPHP sobre PHP 8.4 con OPcache en modo producción (`validate_timestamps=0`), Composer `--no-dev --classmap-authoritative` y arranque con `php artisan optimize`.
- **`web/Dockerfile.prod`**: compila el bundle de producción de Angular (`apiUrl: '/api'`) y lo sirve con Nginx (`gzip`, caché inmutable para assets, fallback SPA y proxy inverso de `/api/` hacia `api:8000` en el mismo origen).
- **`docker-compose.prod.yml`**: expone únicamente el puerto de `web` (`APP_PORT`) y mantiene `api` y `db` aislados en la red interna con healthchecks.

### Desplegar en un servidor

Por defecto, el puerto publicado de Nginx es `127.0.0.1:18080`; evita el conflicto con el puerto 8080 de Coolify y no publica la aplicación en la red. Con Coolify, configura el dominio en el servicio `web` (puerto interno 80) y mantén la API y PostgreSQL sin puertos publicados. Para una prueba local, ajusta `APP_URL` y `FRONTEND_URL` a la URL que usarás en el navegador; si utilizas un túnel SSH, conserva la URL de su extremo local.

```bash
cp .env.prod.example .env.prod
```

Edita `.env.prod` con tu dominio, una contraseña segura para PostgreSQL y una clave `APP_KEY` generada con:

```bash
docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Construye y levanta el stack de producción:

```bash
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build
```

Para crear la cuenta inicial de administrador en producción, utiliza el comando interactivo (no incluye contraseñas en el historial):

```bash
docker compose -f docker-compose.prod.yml --env-file .env.prod exec api php artisan app:create-admin
```

Los seeders de demostración no crean cuentas ni datos en producción.

### Datos de demostración en un laboratorio aislado

En un entorno desechable y privado, configura `APP_ENV=local` e `INSTALL_DEV_DEPENDENCIES=true` antes de construir la imagen. Usa una base de datos diferente de producción, por ejemplo `ticketing_lab`, y mantén `APP_PORT` ligado a localhost. Después de construir y arrancar, ejecuta:

```bash
docker compose -f docker-compose.prod.yml --env-file .env.lab exec api php artisan migrate:fresh --seed --force
```

**Atención:** `migrate:fresh` elimina todas las tablas de la base seleccionada. No lo ejecutes sobre datos reales. Crea `.env.lab` a partir de `.env.prod.example`, ajusta los valores anteriores y despliega con ese mismo archivo, idealmente en un proyecto Compose separado; nunca utilices el modo de demostración en un servidor público.

### Demo de portfolio

Usa una base separada denominada `ticketing_demo`. Configura `APP_ENV=demo`,
`INSTALL_DEV_DEPENDENCIES=true` y una `DEMO_PASSWORD` fuerte (mínimo 12 caracteres)
en el entorno del despliegue, nunca en Git. Después de migrar la base, ejecuta
`php artisan db:seed --force` una sola vez. Las tres cuentas demo usan esa
contraseña; los usuarios ficticios adicionales reciben contraseñas aleatorias.
No compartas la contraseña de administración con personas que no deban gestionar
los datos de la demo. Los seeders siguen bloqueados en producción.
