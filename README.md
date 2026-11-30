# HOTEL GEMA

Sistema interno para administrar el Hotel Gema de Llallagua, Potosí, Bolivia. Implementado con Laravel 12, PHP 8.2+, MySQL, Blade, Bootstrap 5, Bootstrap Icons y JavaScript puro. Zona horaria `America/La_Paz`, interfaz en español y moneda bolivianos (Bs).

## Inicio rápido en este equipo Windows

Las dependencias y los recursos frontend ya están instalados. Se preparó una base local **vacía**, independiente de las bases de XAMPP, en `.tools/mysql-data`, puerto **3307**. `.env` contiene una clave de aplicación y una contraseña aleatoria de base de datos; ambos quedan fuera de Git. No hay cuentas predeterminadas ni operaciones de ejemplo en `hotel_gema`.

Desde PowerShell, en la carpeta del proyecto:

```powershell
# Primera ejecución: inicia la base preparada, crea tu administrador y abre el servidor.
powershell -ExecutionPolicy Bypass -File scripts/start-local.ps1 -CreateAdmin

# Ejecuciones posteriores:
powershell -ExecutionPolicy Bypass -File scripts/start-local.ps1
```

Abre **http://127.0.0.1:8000**. El comando de administrador solicita nombre, correo y contraseña oculta, con confirmación. Usa mínimo 12 caracteres con letras y números. El script utiliza `C:\xampp\php\php.exe` si PHP no está en PATH, y arranca únicamente la instancia aislada cuando corresponde al puerto configurado. Al salir detiene la instancia de base de datos que él mismo inició.

La carpeta `.tools` es solo del entorno local y no se publica en GitHub. Para otra máquina, sigue la instalación estándar. La instancia preparada sirve para desarrollo; producción debe usar una versión mantenida de MySQL/PHP y credenciales propias.

## Instalación estándar

Requisitos: PHP 8.2 o superior compatible con Laravel 12; extensiones PDO MySQL, mbstring, DOM/XML, curl, fileinfo, openssl, tokenizer, session, ctype y ZIP para instalar dependencias; Composer 2; MySQL 8.0+ con InnoDB; Node.js y npm únicamente para preparar Bootstrap. SQLite/PDO SQLite se usa para pruebas rápidas.

```bash
composer install
cp .env.example .env
php artisan key:generate
npm ci
npm run build
```

En Windows usa `Copy-Item .env.example .env`. Si PHP/Composer no están en PATH en este equipo:

```powershell
& C:\xampp\php\php.exe -d extension=zip .tools/composer.phar install
& C:\xampp\php\php.exe artisan key:generate
```

`npm run build` copia Bootstrap e iconos a `public/vendor`; no hay servidor Node, React, Vite ni CDN en tiempo de ejecución. Los recursos generados de `public/vendor` se conservan en Git para facilitar despliegues sin Node en el VPS.

### MySQL

En una consola administrativa de MySQL, reemplaza la contraseña indicada por una propia:

```sql
CREATE DATABASE hotel_gema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hotel_gema'@'localhost' IDENTIFIED BY 'REEMPLAZAR_CON_CLAVE_PROPIA';
GRANT ALL PRIVILEGES ON hotel_gema.* TO 'hotel_gema'@'localhost';
```

Configura `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hotel_gema
DB_USERNAME=hotel_gema
DB_PASSWORD="TU_CLAVE_PROPIA"
```

El usuario MySQL debe poder conectarse desde el host configurado. No uses las credenciales de desarrollo en producción. Si MySQL está en otra máquina, configura TLS mediante `MYSQL_ATTR_SSL_CA` y limita el acceso de red.

```bash
php artisan config:clear
php artisan migrate
php artisan hotel:admin
php artisan serve --host=127.0.0.1 --port=8000
```

No ejecutes `migrate:fresh` sobre datos del hotel. El seeder no crea usuarios ni operaciones ficticias.

## Funciones y permisos

| Módulo | Administrador | Recepcionista | Cajero |
|---|---|---|---|
| Dashboard operativo | Sí | Sí | Sí |
| Ingresos del dashboard | Sí | No | Sí |
| Huéspedes e historial | Gestionar | Gestionar | Solo datos de la reserva consultada |
| Habitaciones | Gestionar | Consultar disponibilidad | No |
| Reservas | Gestionar | Gestionar | Consultar y ver saldos |
| Check-in / Check-out | Sí | Sí | No |
| Pagos y comprobantes | Sí | No | Sí |
| Reportes | Todos | No | Pagos e ingresos |
| Usuarios | Crear, editar, desactivar | No | No |

La autorización se aplica en las rutas, además del menú. Las contraseñas se almacenan con hashing; hay protección CSRF, regeneración de sesión, limitación de intentos de acceso, sesiones cifradas, validación de formularios, escape de salida Blade y consultas Eloquent parametrizadas.

### Reglas implementadas

- Un huésped se identifica por documento único. Solo se eliminan huéspedes y habitaciones sin reservas asociadas.
- Las reservas pendientes, confirmadas y en curso bloquean fechas. Se rechaza `ingreso_existente < salida_nueva AND salida_existente > ingreso_nuevo`. La salida de una reserva puede coincidir con el ingreso de la siguiente.
- Crear y editar reservas bloquea las filas de habitaciones dentro de una transacción. Los bloqueos se adquieren ordenados y hay reintentos ante deadlocks. La disponibilidad mostrada es informativa; se vuelve a comprobar al guardar.
- No se reserva una habitación en limpieza o mantenimiento. Una habitación ocupada puede reservarse para fechas futuras libres; el check-in exige disponibilidad física y ninguna estadía activa.
- Solo se editan reservas pendientes/confirmadas. Una cancelación conserva el historial. Se bloquea la cancelación con pagos para evitar perder trazabilidad; no hay devoluciones automáticas ni reglas de penalidad inventadas.
- Check-in requiere reserva confirmada y una fecha dentro del intervalo reservado. Registra la hora real y ocupa la habitación. Check-out registra la hora, finaliza la reserva y deja la habitación disponible. El administrador puede pasarla a limpieza.
- El total es **noches reservadas × tarifa acordada**, calculado desde los datos originales, sin duplicarlo en otra columna. No se aplican recargos ni descuentos automáticos por llegada tardía o salida anticipada. Una extensión se gestiona como otra reserva para las noches adicionales, respetando disponibilidad.
- El check-out conserva saldos pendientes; caja puede cobrarlos después. La confirmación muestra ese saldo. Los pagos son parciales, positivos, con dos decimales y sin sobrepago. Se serializan por reserva y el formulario tiene un identificador para evitar duplicaciones por reenvío.
- Los ingresos se suman desde pagos recibidos, nunca desde importes de reservas. Los comprobantes son internos, imprimibles y no constituyen factura fiscal.
- Ocupación histórica se calcula por horas de estadía real dentro del período, respecto del inventario actual de habitaciones. No existe historial de altas/bajas de inventario; esta limitación se indica en el reporte.
- Los usuarios se desactivan para conservar autoría. No se permite desactivar la propia cuenta administradora ni eliminar el último administrador activo.

Las reglas de cobro por horario, devoluciones y cancelación con anticipos deben definirse con el hotel antes de ampliar ese alcance. El documento académico se utilizó como referencia; el pedido explícito prevalece sobre menciones de facturación electrónica o servicios extra.

## Archivos principales

| Ubicación | Contenido |
|---|---|
| `app/Models` | Usuario, huésped, habitación, reserva y pago; relaciones y cálculos |
| `app/Services/HotelService.php` | Transacciones de reservas, estadías y pagos |
| `app/Http/Controllers` | Autenticación, CRUD, dashboard y reportes |
| `app/Http/Middleware/RequireRole.php` | Restricción por rol y cuenta activa |
| `app/Console/Commands/CreateAdmin.php` | Creación interactiva de administrador |
| `database/migrations` | Tablas, claves foráneas, índices y estados |
| `resources/views` | Layout reutilizable, formularios y vistas de cada módulo |
| `public/css/hotel.css`, `public/js/hotel.js` | Identidad visual, adaptación móvil, confirmaciones y cálculo previo |
| `routes/web.php` | Rutas protegidas por autenticación y roles |
| `tests/Feature`, `tests/Unit`, `tests/Integration` | Pruebas de negocio, permisos, importes y concurrencia real |
| `deploy/nginx.conf.example` | Configuración de Nginx para despliegue manual |

## Pruebas

Pruebas rápidas con SQLite en memoria:

```bash
php artisan config:clear
php artisan test
```

Pruebas con MySQL/InnoDB, incluidas operaciones simultáneas en procesos PHP independientes:

1. Crea **hotel_gema_test**, separada de la base real, con el mismo charset, y concede acceso al usuario de pruebas.
2. Configura host, puerto y usuario mediante las variables de entorno o `.env` local de pruebas.
3. Ejecuta:

```bash
php artisan config:clear
php vendor/phpunit/phpunit/phpunit -c phpunit.mysql.xml --testdox
```

**La suite MySQL vacía `hotel_gema_test`.** No apunta a `hotel_gema`. El arranque de las pruebas rechaza bases sin sufijo `_test` o distintas de SQLite `:memory:`. No ejecutes pruebas sobre producción. Los registros ficticios pertenecen exclusivamente a pruebas.

Consulta `docs/VERIFICACION.md` para resultados ejecutados y limitaciones.

## GitHub privado: subida manual

Crea un repositorio **privado** vacío en GitHub y ejecuta desde esta carpeta, sustituyendo el propietario y repositorio:

```bash
git init
git branch -M main
git add .
git status
git diff --cached --stat
git commit -m "Implementar sistema de administración Hotel Gema"
git remote add origin git@github.com:TU_USUARIO/TU_REPOSITORIO.git
git push -u origin main
```

Antes del commit, comprueba que `.env`, `.tools`, credenciales, bases, logs y datos personales no estén incluidos. `.gitignore` también excluye los documentos académicos originales para evitar publicar información personal accidentalmente. `composer.lock` y `package-lock.json` sí deben incluirse. No se crearon GitHub Actions, workflows ni despliegues automáticos.

## VPS Ubuntu: despliegue manual por SSH

Ejemplo con Ubuntu 24.04 y PHP 8.3; ajusta la versión/socket al servidor. Usa un usuario de despliegue propio, MySQL local y un dominio que apunte a la IP del VPS.

```bash
sudo apt update
sudo apt install nginx mysql-server php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath unzip git composer certbot python3-certbot-nginx
sudo mkdir -p /var/www/hotel-gema
sudo chown "$USER":www-data /var/www/hotel-gema
git clone git@github.com:TU_USUARIO/TU_REPOSITORIO.git /var/www/hotel-gema
cd /var/www/hotel-gema
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Configura MySQL como arriba y edita `.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hotel.example.com
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
SESSION_SECURE_COOKIE=true
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hotel_gema
DB_USERNAME=hotel_gema
DB_PASSWORD="CLAVE_PROPIA_DEL_SERVIDOR"
```

Conserva `APP_KEY` y respáldala de forma privada. No la regeneres en cada actualización. Bootstrap ya está en `public/vendor`; si lo cambias, ejecuta `npm ci && npm run build` localmente y sube el resultado, o ejecuta esos comandos en el VPS con Node disponible.

```bash
php artisan migrate --force
php artisan hotel:admin
sudo chown -R "$USER":www-data /var/www/hotel-gema
sudo find /var/www/hotel-gema -type d -exec chmod 750 {} \;
sudo find /var/www/hotel-gema -type f -exec chmod 640 {} \;
sudo chmod -R ug+rwX storage bootstrap/cache
chmod 640 .env
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Copia `deploy/nginx.conf.example` a `/etc/nginx/sites-available/hotel-gema`, cambia `server_name`, verifica el socket y habilita el sitio. La raíz pública **debe ser `/var/www/hotel-gema/public`**.

```bash
sudo cp deploy/nginx.conf.example /etc/nginx/sites-available/hotel-gema
sudo nano /etc/nginx/sites-available/hotel-gema
sudo ln -s /etc/nginx/sites-available/hotel-gema /etc/nginx/sites-enabled/hotel-gema
sudo nginx -t
sudo systemctl reload nginx
sudo certbot --nginx -d hotel.example.com
sudo certbot renew --dry-run
```

Certbot requiere DNS correcto y puertos 80/443 accesibles. Mantén SSH habilitado al configurar firewall y no expongas MySQL públicamente. Comprueba acceso, permisos, un flujo de prueba autorizado y la impresión antes de utilizar datos reales.

### Actualización manual

Haz un respaldo de MySQL y `.env` antes de cada actualización. En el VPS:

```bash
cd /var/www/hotel-gema
php artisan down
git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo systemctl reload php8.3-fpm
php artisan up
```

Si un paso falla, resuélvelo antes de reabrir. La reversión debe considerar tanto el commit anterior como un respaldo compatible de la base; no uses `migrate:fresh` ni reviertas migraciones a ciegas.

### Copias y restauración

Utiliza un usuario de respaldo y almacena las copias fuera de `public`, fuera de Git y con acceso restringido. El `-p` solicita la contraseña sin ponerla en el historial:

```bash
mysqldump -u USUARIO_RESPALDO -p --single-transaction --no-tablespaces hotel_gema > /RUTA_PRIVADA/hotel_gema_FECHA.sql
```

Prueba la restauración primero en una base independiente. Conserva una copia privada de `.env` y de `APP_KEY`. Para restaurar una copia verificada, en una base de destino preparada:

```bash
mysql -u USUARIO_RESTAURACION -p BASE_DESTINO < /RUTA_PRIVADA/hotel_gema_FECHA.sql
```

## Manual de uso

Lee `docs/MANUAL_USUARIO.md`. Para problemas de conexión, verifica que MySQL esté iniciado, revisa `.env` y ejecuta `php artisan config:clear`. Los errores del servidor se registran en `storage/logs/laravel.log`; nunca publiques ese archivo ni actives `APP_DEBUG` en producción.

Referencia técnica de compatibilidad: [política oficial de versiones de Laravel](https://laravel.com/framework/docs/13.x/releases). Laravel 12 se eligió por el PHP 8.2 disponible; planifica la actualización antes del fin de su soporte de seguridad.
