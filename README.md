# Sistema de Gestión de Laboratorio de TI

Plataforma web institucional desarrollada con **PHP 8.4** y **Laravel 13** para la administración centralizada de diez laboratorios de cómputo (`LAB 1` a `LAB 10`), 200 estaciones de trabajo (`PC-01` a `PC-20` por sala), proyectores multimedia, horarios académicos, reservas protegidas, software, licencias, incidencias, mantenimientos y bitácora de auditoría, integrando un **Mapa Arquitectónico Interactivo en 3D** con **WebGL** y **CSS3D**.

## Requisitos del entorno

- **PHP 8.4+** (con extensiones `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip`)
- **Composer 2.x**
- **MariaDB 10.x / 11.x** o **SQLite 3**
- **Node.js 20+** y **npm** (Vite 7 + Tailwind CSS 4)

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
docker compose up --build -d
```

- Aplicación web: `http://localhost:8000`
- phpMyAdmin: `http://localhost:8081`

## Roles institucionales

- **Administrador:** Aprobación y gestión de cuentas, horarios fijos de docentes, liberación de estaciones y auditoría de bitácora.
- **Encargado de Laboratorio:** Control operativo de salas, hardware, proyectores, software/licencias, incidencias y mantenimientos.
- **Docente:** Consulta de disponibilidad, programación y reserva de salas completas y solicitud de software.
- **Alumno:** Consulta de disponibilidad en tiempo real, apartado de estaciones individuales y reporte de averías.
