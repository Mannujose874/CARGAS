# BUJIC Cargas

Herramienta interna del **Buró Jurídico Integral de Cobranza (BUJIC)** para:

- **Cargar carteras** (archivos TXT) a la base de datos compartida con el CRM.
- **Consultar al deudor** desde un CRM, con permisos por gestor y por columna.

Hecho con Laravel 13 y PHP 8.3 o superior, sobre MariaDB/MySQL.

## Funciones

**Cargas**
- **GENERAL** (26 columnas): modo *Reemplazar* (se arma una tabla aparte y se intercambia de forma atómica) y modo *Agregar*.
- **RAC** (23 columnas): cada subcartera se identifica por `agen_asig`.
  - *Modo limpio*: reemplaza solo las subcarteras que vienen en el archivo.
  - *Modo admin*: reemplaza toda la tabla.
- Vista previa y validación antes de cargar, respaldo de la versión anterior con botón de **restaurar**, y cancelación de cargas en curso.
- Las cargas corren en segundo plano con un worker de colas.
- Botón para **sanitizar** la tabla de cada cartera (`SanitizarTabla`).

**CRM**
- Búsqueda por subcrédito o por nombre, ficha en tarjetas e historial de comentarios.
- **Permisos por gestor y por cartera**, columna por columna.

**Administración**
- **Procesos**: cargas en curso, cola y trabajos fallidos.
- **Logs**: historial de cargas.
- **Sesiones**: registro de accesos (correo, hora, IP, intentos fallidos).
- **Asistencia**: primera y última gestión por usuario y día, con descarga a Excel.

## Roles

| Rol | Puede |
|---|---|
| `admin` | Todo, incluida la gestión de usuarios |
| `sistemas` | Cargas, procesos, logs, sesiones y asistencia |
| `gestor` | Solo el CRM, según sus permisos |

## Instalación

Requisitos: PHP 8.3+ (extensiones `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `xml`) y Composer.

```bash
git clone <URL-del-repositorio>
cd <carpeta>
composer install
cp .env.example .env      # en Windows: copy .env.example .env
php artisan key:generate
```

Completa el `.env` con los datos de la base (ver la siguiente sección) y limpia la caché:

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

Inicio en Windows: `iniciar.bat` (abre el servidor y el worker). Para cerrarlos: `detener.bat`.
En otros sistemas: `php artisan serve` y, en otra terminal, `php artisan queue:work --timeout=3600 --tries=1`.

## Configuración (`.env`)

El archivo `.env.example` trae todas las variables sin valores. Las principales:

| Variable | Para qué sirve |
|---|---|
| `DB_*` | Base principal de la app (usuarios, cola, historial, comentarios) |
| `DB_HOSTING_*` | Conexión `hosting` (nube) |
| `DB_LOCAL_*` | Conexión `local` (pruebas) |
| `CRM_CARTERA_CONEXION` | De qué conexión lee el CRM (`local` o `hosting`) |
| `CARGA_GENERAL_CONEXIONES` | Dónde se aplican las cargas GENERAL (la primera es la principal; se pueden poner varias: `local,hosting`) |
| `CARGA_RAC_CONEXIONES` | Dónde se aplican las cargas RAC (igual que la anterior) |
| `CARGA_GENERAL_TABLA` / `CARGA_RAC_TABLA` | Opcional: cargar en una tabla de prueba |
| `SESSION_LIFETIME` | Minutos de inactividad antes de cerrar sesión (60 recomendado) |

## Reglas importantes

- **Nunca** subas el `.env` ni volcados `.sql` al repositorio: contienen contraseñas y datos reales de deudores.
- **No ejecutes** `migrate:fresh` ni `migrate:reset`: borran la base. Para crear tablas faltantes usa solo `php artisan migrate`.
- **Un solo worker a la vez.** Los trabajos de carga viven en la tabla `jobs` de la base compartida y el archivo existe solo en la máquina de quien lo subió. Quien no haga cargas, que inicie solo `php artisan serve`.
- La base en la nube solo acepta conexiones de IPs autorizadas (cPanel → MySQL remoto).
- Las contraseñas de usuarios las cambian `sistemas` o `admin` desde **Usuarios**.

## Pantallas principales

| Ruta | Descripción |
|---|---|
| `/login` | Inicio de sesión |
| `/sistemas/cargas/general` | Carga GENERAL |
| `/sistemas/cargas/rac` | Carga RAC |
| `/crm/{cartera}` | Consulta de deudores (`general`, `rac`) |
| `/crm/accesos` | Permisos por gestor |
| `/admin/procesos`, `/admin/logs`, `/admin/sesiones`, `/admin/asistencia` | Control y auditoría |

## Pendientes

- Carga de BBVA.
- Reglas de negocio de RAC y del CRM.
- Despliegue en un servidor fijo con el worker siempre encendido.
- Usuario de base con permisos mínimos y conexión cifrada.
