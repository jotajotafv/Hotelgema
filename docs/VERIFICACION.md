# Verificación de la implementación

Fecha: 29 de noviembre de 2026, zona horaria America/La_Paz.

## Entorno utilizado

- Windows, PHP 8.2.12 de XAMPP, Laravel 12.74.0, Composer 2.11.3.
- MariaDB 10.4.32 de XAMPP, con conexión Laravel `mysql`, tablas InnoDB y una instancia aislada en puerto 3307.
- SQLite en memoria para pruebas rápidas.
- Node.js 24.15.0, npm 11.12.1, Bootstrap 5.3.8 y Bootstrap Icons 1.13.1.
- Microsoft Edge en modo headless, automatizado con Playwright, para el flujo web y capturas.

## Comprobaciones ejecutadas

| Comprobación | Resultado |
|---|---|
| `php artisan test` | 17 pruebas, 173 comprobaciones, aprobadas |
| `php vendor/phpunit/phpunit/phpunit -c phpunit.mysql.xml --testdox` | 20 pruebas, 195 comprobaciones, aprobadas |
| Dos reservas simultáneas en la misma habitación | La segunda espera el bloqueo y rechaza la superposición |
| Dos pagos simultáneos de Bs 80 sobre saldo de Bs 100 | Solo uno se acepta; saldo final Bs 20 |
| Pago concurrente con cancelación | La cancelación ve el pago confirmado y se rechaza |
| Rutas, caché de configuración y compilación Blade | Completadas correctamente |
| Sintaxis PHP, JavaScript y script PowerShell | Correcta |
| Composer validate y requisitos de plataforma | Correctos |
| Composer audit sobre dependencias bloqueadas | Sin avisos de vulnerabilidad reportados al ejecutar |
| Preparación frontend `npm run build` | Correcta, recursos servidos localmente |
| `scripts/start-local.ps1` desde base detenida | Inició MariaDB y Artisan; acceso HTTP 200 al formulario de inicio de sesión |
| `.gitignore` | Excluye `.env`, herramientas, dependencias, bases SQLite y logs |

La suite cubre autenticación, cierre de sesión, limitación de intentos, cuentas desactivadas, roles, CRUD, historial, disponibilidad, reservas contiguas, validación al editar, estados de habitaciones, check-in/out, pagos parciales, reenvíos de pagos, saldos, cancelaciones, comprobantes, reportes, hashing de contraseñas y creación del administrador.

## Navegador

Se ejecutó el flujo completo en una base de pruebas independiente:

1. Acceso y autenticación; rechazo HTTP 419 de un POST sin token CSRF.
2. Registro de huésped y habitación desde sus formularios.
3. Reserva de dos noches, tarifa Bs 150,50 y cálculo JavaScript de Bs 301,00.
4. Check-in mediante ventana de confirmación.
5. Pago parcial de Bs 100, comprobante y saldo Bs 201.
6. Check-out mediante confirmación, conservando el saldo.
7. Dashboard y reporte de ingresos.
8. Vista de 390 px sin desbordamiento horizontal, navegación por menú y cierre de sesión.

Resultado: aprobado, sin errores JavaScript. Se inspeccionaron visualmente capturas del inicio de sesión, dashboard de escritorio, dashboard móvil y comprobante con estilos de impresión. Las capturas y las herramientas temporales de QA están bajo `.tools/qa` y no se suben al repositorio.

## Alcance de la verificación

- La conexión de producción se configura para MySQL. En esta máquina se ejecutaron pruebas contra **MariaDB**, no contra un servidor Oracle MySQL 8 independiente.
- No se ejecutó un despliegue real en VPS ni se emitió un certificado: se entregan instrucciones y configuración para hacerlo manualmente con el dominio y servidor elegidos.
- No se publicó un repositorio en GitHub ni se configuraron automatizaciones.
- La revisión de impresión comprobó estilos en navegador; no se utilizó una impresora física.
- La base operativa `hotel_gema` se entregó sin cuentas, huéspedes, habitaciones, reservas ni pagos. Los registros de QA solo estuvieron en `hotel_gema_test`.
- La aceptación con personal real del hotel y las políticas de devoluciones/recargos quedan para la puesta en marcha. No hay pruebas de carga a gran escala ni se afirma una auditoría de seguridad externa.
