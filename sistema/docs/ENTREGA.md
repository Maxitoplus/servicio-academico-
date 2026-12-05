# Servicio Académico — guía de revisión y entrega

## Alcance y entorno
Laravel 12, PHP 8.2 o compatible, MariaDB, Blade, Fortify, Eloquent, Dompdf. Rama `feature/avance-modulos`. La rama incorpora una base previa desarrollada en equipo; documentar contribuciones y autorización de reutilización para la entrega individual. Los datos DEMO8B son sintéticos, no operaciones escolares reales.

## Inicio local (Windows)
Desde `sistema`, iniciar MySQL en XAMPP. Si se trata de una instalación nueva, preparar `.env` local con una base vacía dedicada y credenciales propias; nunca copiar secretos al repositorio. Instalar dependencias con `composer install` y `npm ci`; ejecutar `npm run build`. Generar APP_KEY únicamente para una instalación nueva sin datos cifrados. Ejecutar `php artisan migrate`. Usar cuentas de desarrollo existentes; inspeccionar UserSeeder antes de usarlo en una instalación nueva. Configurar 2FA. Iniciar con `php artisan serve --host=127.0.0.1 --port=8000`.

No usar `migrate:fresh`, `db:wipe` ni reiniciar APP_KEY sobre una base existente. Las claves de demostración se entregaron localmente al crear las cuentas; no publicar contraseñas o secretos 2FA. `DemostracionEscolarSeeder` solo está permitido en la base local `laravel`, requiere cuentas de administrador y cajero y un ciclo activo vigente. No ejecutarlo en producción.

## Pruebas reproducibles
`php vendor/bin/phpunit --configuration phpunit.escolar.xml` ejecuta únicamente la suite escolar. Requiere PHPUnit y pdo_sqlite. Cada caso crea sus registros en SQLite `:memory:` y verifica el entorno antes de migrar. No utiliza RefreshDatabase ni migrate:fresh. No emplear este archivo de configuración para producción. El archivo contiene una clave fija exclusivamente de prueba, no una clave del sistema. `actingAs` simula sesiones autenticadas y los campos 2FA confirmados: comprueba las restricciones de ruta, no el desafío TOTP real. Laravel desactiva CSRF en pruebas HTTP; debe comprobarse por separado.

El script `scripts/verificar-entrega.ps1` valida PHP y las vistas compiladas y ejecuta la suite. No cambia `.env` ni ejecuta migraciones en MariaDB. La prueba de archivos utiliza un disco falso y no los documentos reales. SQLite no sustituye pruebas MariaDB de DECIMAL, colaciones, funciones SQL específicas, restricciones y bloqueos concurrentes.

## Evidencias de aceptación
| Área | Evidencia por obtener |
|---|---|
| Acceso | Login, TOTP real, logout, usuario desactivado y rutas ajenas bloqueadas |
| Catálogos | Altas/ediciones, duplicados, capacidad y estados relacionados |
| Alumnos | CURP estructural y única, expediente, archivos privados y baja |
| Inscripciones | Grupo/ciclo, duplicados, cupo y cierre con historial |
| Finanzas | Cargo, abonos, saldo, fecha límite, cancelación, PDF, CSV y bitácora |
| Académico | Horarios sin cruces, calificaciones válidas y alcance docente |
| Familia | Solo hijos vinculados, historial, horarios, cargos y descargas autorizadas |
| Reportes | Comparar cifras con consultas MariaDB y filtros de ciclo |
| Respaldos | Generación, programación real y restauración en una base descartable |
| Interfaz | Navegación con teclado, zoom, contraste y pantallas pequeñas |

Comprobaciones locales adicionales: `php artisan escuela:verificar-finanzas`, `php artisan migrate:status`, `php artisan route:list -v`, `php artisan schedule:list`, `php artisan escuela:respaldo`. No ejecutar restauraciones sobre `laravel`. Conservar evidencia de salida y fecha, sin contraseñas, documentos de menores, tokens ni datos reales. Revisar que los archivos privados no respondan mediante su URL antigua y que el almacenamiento no quede expuesto por el servidor web.

## Flujo de demostración
1. Administrador: dashboard, catálogo, directorio y expediente, inscripción y configuración.
2. Cajero: consultar un cargo de prueba, abonar, verificar saldo, descargar recibo. Administrador: cancelar y comprobar el saldo y la bitácora.
3. Docente: abrir sus asignaciones y registrar una calificación en un periodo no ocupado.
4. Tutor y alumno: consultar solo sus registros; intentar acceder a otro identificador y verificar rechazo.
5. Dirección: mostrar reportes por ciclo. Administrador: mostrar auditoría y estado de respaldos.

## Límites y pendientes de validación
- No hay evidencia de pruebas concurrentes reales, auditoría externa, accesibilidad WCAG certificada, disponibilidad medida o despliegue HTTPS verificado.
- Respaldos SQL no incluyen automáticamente expedientes privados; probar recuperación y respaldar también archivos de forma protegida. El scheduler necesita un proceso permanente o cron/Task Scheduler.
- CURP se valida por estructura y unicidad, no consulta RENAPO. El alcance de permisos y las reglas institucionales requieren aprobación. No se integra pasarela bancaria real.
- Calificaciones registradas no cuentan todavía con flujo completo de corrección auditada; edición de cuentas no cambia roles ni contraseñas. RH tiene un panel informativo. No afirmar que los requisitos pendientes estén cubiertos.
- No entregar como aprobado hasta contar con los resultados de pruebas y la revisión de los criterios de la rúbrica.
