# Sistema de Gestión de Laboratorio de TI

Plataforma web institucional desarrollada con **PHP 8.4** y **Laravel 13** para la administración centralizada de diez laboratorios de cómputo (`LAB 1` a `LAB 10`), 200 estaciones de trabajo (`PC-01` a `PC-20` por sala), proyectores multimedia, horarios académicos, reservas protegidas, software, licencias, incidencias, mantenimientos y bitácora de auditoría, integrando un **Mapa Arquitectónico Interactivo en 3D** con **WebGL** y **CSS3D**.

## Problema y alcance

La gestión manual o en hojas de cálculo provoca empalmes de horarios, falta de visibilidad sobre la disponibilidad real de salas/PCs y trazabilidad limitada de incidencias, préstamos y cambios administrativos. El sistema resuelve esto centralizando:
- Portal público con mapa 3D, consulta bajo demanda vía `fetch()`, horarios (lunes a sábado) y reporte de averías.
- Cuatro paneles privados por rol (`admin`, `encargado`, `docente`, `alumno`).
- Reservas y apartados de PC con transacciones (`DB::transaction`) y bloqueo pesimista (`lockForUpdate()`).
- Auditoría en bitácora, bajas lógicas (`SoftDeletes`), exportación CSV/PDF e importación CSV.

## Requisitos del entorno

- **PHP 8.4+** (`curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip`) y **Composer 2.x**
- **MariaDB 10.x / 11.x** o **SQLite 3**
- **Node.js 20+** y **npm** (Vite 7 + Tailwind CSS 4)
- **Docker** y **Docker Compose** (opcional para ejecución en contenedores)

## Instalación y ejecución local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

## Ejecución con Docker

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec server php artisan key:generate
docker compose exec server php artisan migrate --seed
```

- Aplicación web: `http://localhost:8000`
- phpMyAdmin: `http://localhost:8081`

## Roles y cuentas de demostración

Credenciales semilla definidas en `config/sglti.php` y `.env.example` (cambiar en producción):

| Rol | Correo | Contraseña | Responsabilidades principales |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin@sglti.edu.mx` | `AdminSGLTI2026!` | Cuentas, horarios fijos, altas/bajas lógicas, bitácora y reportes CSV/PDF. |
| **Encargado de Lab** | `encargado@sglti.edu.mx` | `ManagerSGLTI2026!` | Estado de PCs/proyector, software/licencias, incidencias y mantenimientos. |
| **Docente** | `docente@sglti.edu.mx` | `TeacherSGLTI2026!` | Disponibilidad, solicitud de horarios fijos, reserva de salas y software. |
| **Alumno** | `alumno@sglti.edu.mx` | `StudentSGLTI2026!` | Consulta en tiempo real, apartado de PC individual y reporte de averías. |

## Respaldo y actualización

- **Respaldo de MariaDB (Docker):**
  ```bash
  docker compose exec db mariadb-dump -u"${DB_USERNAME:-laboratorio_user}" -p"${DB_PASSWORD:-laboratorio_pass}" "${DB_DATABASE:-laboratorios_ti}" > backup_sglti.sql
  ```
- **Restauración rápida:**
  ```bash
  docker compose exec -T db mariadb -u"${DB_USERNAME:-laboratorio_user}" -p"${DB_PASSWORD:-laboratorio_pass}" "${DB_DATABASE:-laboratorios_ti}" < backup_sglti.sql
  ```
- **Actualización de código, migraciones y assets:**
  ```bash
  git pull
  composer install --no-interaction --optimize-autoloader
  npm install && npm run build
  php artisan migrate --force
  php artisan optimize:clear
  ```
  *(En Docker, ejecuta los comandos de `composer`/`php artisan` dentro de `docker compose exec server ...`.)*

## Seguridad de repositorio (Git)

Mantén el repositorio libre de secretos y artefactos generados: nunca subas `.env`, `.env.production`, claves en `storage/*.key`, respaldos `.sql`, `vendor/`, `node_modules/` ni `public/build/` (ya ignorados en `.gitignore`). Usa únicamente `.env.example` como plantilla sin credenciales reales de producción.
