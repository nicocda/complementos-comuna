# Gestión interna — módulos de trabajo

Aplicación web interna con usuarios, roles y permisos por módulo. El primer módulo es el de **comunicación y autorización de reparaciones** de la flota.

Stack: Laravel 13, Filament 5 (panel), spatie/laravel-permission, MySQL en producción y SQLite en desarrollo.

## Módulos

### Flota

- **Unidades**: número de interno (opcional para implementos S/N), tipo, descripción, patente, estado (activa / en maestranza / de baja) y unidad a la que está acoplado cada implemento.
- **Conductores**: pueden estar vinculados a un usuario del sistema y tener varias unidades asignadas.
- **Importar planilla**: CSV con columnas `NRO;TIPO;VEHICULO;NRO2;VEHICULO2;CONDUCTOR`. Ver [docs/plantilla-flota.csv](docs/plantilla-flota.csv). Si se vuelve a importar, actualiza sin duplicar.

### Propuestas

Seguimiento interno de las propuestas de la comuna.

```text
Presentada → En evaluación → Aprobada → En ejecución → Completada
     │             ├──→ Rechazada
     └──→ Rechazada└──→ En pausa (también desde Aprobada y En ejecución; vuelve adonde estaba)
```

- **Ficha**: título, descripción, área, barrio o lugar, quién la propone, responsable, prioridad, fecha objetivo y presupuesto estimado.
- **Bitácora**: qué se hizo, con quién se habló y qué se decidió, con fecha y autor. Se corrige, no se borra.
- **Acciones**: qué hay que hacer, quién lo hace y cuándo vence. De ahí sale el porcentaje de avance. No se puede completar una propuesta con acciones pendientes.
- **Historial de cambios**: automático (estados y ediciones).
- **Vistas**: lista (agrupable por área, con filtros de atrasadas y «donde participo») y tablero kanban por estado.

Rechazar y pausar piden motivo; completar pide un comentario de cierre. Aprobar y rechazar requiere permiso de aprobación. Quien tiene una acción asignada puede cambiar su estado y escribir en la bitácora.

### Mensajes

Chat interno para todos los usuarios activos: conversaciones de a dos y un canal general.

- El punto verde indica quién tiene el panel abierto.
- Los mensajes quedan guardados: quien está desconectado los ve al entrar.
- Un mensaje directo a alguien desconectado le manda un email (solo el primero sin leer, y sin el texto).
- Hay una ventanita flotante abajo a la derecha en todas las pantallas, con el contador de no leídos. Se minimiza y recuerda qué conversación tenía abierta al cambiar de página.
- No usa WebSockets (el hosting compartido no los permite): la conversación abierta se actualiza cada 4 segundos y el contador de la ventanita cada 15.
- Cada conversación directa la leen solo sus dos participantes. Los mensajes no se editan ni se borran.

### Reparaciones

Flujo según el procedimiento:

```text
Reportado → Pendiente de aprobación → Autorizado → En reparación → Finalizado
     │               │   └──→ Rechazado
     │               └──→ (devuelto) Reportado
     └──→ Anulado
```

1. **Aviso** del conductor: unidad, problema, tipo (rotura o falla), fecha y número correlativo. Se puede imprimir para firmar y subir el escaneo firmado.
2. **Informe técnico** del encargado: observaciones, urgencia, repuestos o servicio estimado y costo estimado. Al guardarlo se eleva a los superiores.
3. **Decisión** de los superiores: autorizar, rechazar o pedir más información.
4. **Seguimiento**: proveedor, reparación realizada, costo final y fecha.

Cada cambio queda en el historial (quién, cuándo, comentario) y notifica a quien tiene que actuar: campanita del panel y email. Cada solicitud tiene además un botón "Enviar por WhatsApp" que arma el mensaje con el link.

### Combustibles y lubricantes

Registro de cargas por unidad, en reemplazo de la planilla mensual. Cada carga es una línea: fecha, unidad (o un concepto libre como "Pasto calles" o "Poda" cuando no hay unidad), producto, litros, origen y tarea.

- **Productos**: gasoil, infinia diesel, nafta mezcla, nafta pura, nafta infinia, nafta súper y lubricantes (15W40, HIDRO 19, HIDRO 68, HIDRO ATF).
- **Origen**: estación de servicio (por defecto) o una unidad de tipo Tanque (por ejemplo el Tanque Nº 27). Así el resumen no cuenta dos veces los litros: lo comprado en estación se separa de lo entregado desde el tanque.
- **Resumen mensual**: totales por producto (comprado en estación, entregado desde tanque y consumo de unidades) y litros por unidad, con selector de mes.
- Cualquier carga la puede corregir quien tiene permiso de cargar; solo el Administrador las borra.

### Formularios para la comunidad

Páginas públicas, sin usuario, en `/formularios/<nombre>`. El primero es `oblea-monopatin`:

1. La persona (de Cañada Rosquín) carga sus datos, los del vehículo y el certificado de capacitación (PDF o foto, hasta 5 MB) y acepta el aviso de datos personales.
2. En el panel, *Formularios → Inscripciones*, se revisa y se **aprueba** o **rechaza** (con motivo). En ambos casos se le avisa por email.
3. Al aprobar se genera la oblea con código QR (`/oblea/<código>`). Al escanearla muestra si está vigente, con nombre, últimos tres números del DNI y datos del vehículo.
4. Una oblea aprobada se puede **anular**, reenviar por email o mandar por WhatsApp (botón que abre el chat; no es envío automático).

Las respuestas se exportan a planilla desde el listado. Por ahora solo el rol Administrador ve y aprueba.

**Agregar un formulario**: crear una clase que extienda `App\PublicForms\PublicForm` y sumarla en `FormRegistry`. No requiere migración.

## Roles

| Rol | Puede |
| --- | --- |
| Administrador | Todo, incluida la gestión de usuarios |
| Superior | Ver todo, autorizar, rechazar o devolver; ver combustibles |
| Encargado Maestranza | Gestionar flota, cargar avisos, hacer informes, registrar seguimiento, cargar y ver combustibles |
| Conductor | Cargar avisos propios y ver solo los suyos (sin costos) |
| Planificación | Cargar y gestionar propuestas |

En Propuestas, además: Superior ve, carga, aprueba y rechaza; Encargado Maestranza ve y carga; Conductor no tiene acceso.

Los permisos se definen en [app/Support/Permissions.php](app/Support/Permissions.php). Para agregar un módulo nuevo, sumá sus permisos con prefijo (`modulo.accion`) y corré `php artisan db:seed --class=RolesAndPermissionsSeeder`.

## Desarrollo local

Requisitos: PHP 8.3 o superior con `intl`, `pdo_sqlite` y `fileinfo`, y Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # con APP_ENV=local crea usuarios demo (*@demo.test / "password")
php artisan serve               # http://localhost:8000
php artisan queue:work          # en otra terminal, para procesar las notificaciones
```

Los emails en local van a `storage/logs/laravel.log` (`MAIL_MAILER=log`).

## Calidad

```bash
php artisan test                # pruebas (PHPUnit)
vendor/bin/pint --test          # estilo
vendor/bin/phpstan analyse      # análisis estático (Larastan, nivel 6)
```

> Si `phpstan` queda colgado sin consumir CPU, algún firewall/antivirus (p. ej. Avast) está bloqueando la conexión local entre sus procesos. Opciones: agregar una excepción para `php.exe` o correrlo en un solo proceso con `vendor/bin/phpstan analyse --debug`.

## Despliegue

Ver [docs/despliegue-hostinger.md](docs/despliegue-hostinger.md).

## Datos personales

La base contiene nombres de empleados, asignaciones de vehículos y patentes; en la bitácora de propuestas, nombres de las personas con las que se habló (no cargar DNI ni teléfonos); y los mensajes del chat (sin cifrar: quien administre la base puede leerlos); y los datos de vecinos que completan los formularios públicos (DNI, domicilio, email, celular y certificados adjuntos, guardados fuera de la web). Todavía no hay borrado automático de esos datos. **No** se versionan planillas reales ni dumps de la base: la flota se carga desde la app con "Importar planilla".
