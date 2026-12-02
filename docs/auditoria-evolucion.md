# Auditoría inicial y plan de evolución

## Alcance revisado

Se inspeccionaron `AGENTS.md`, `README.md`, `composer.json` y `composer.lock`, `package.json` y `package-lock.json`, los modelos, todas las migraciones, controladores, middleware, rutas web y OIDC, vistas Blade, archivos JS/CSS, configuración OIDC, Docker Compose/Dockerfile y pruebas existentes. `php artisan migrate:status` confirmó que las migraciones conocidas están aplicadas en la base configurada. No se inspeccionaron valores secretos de `.env`.

Versiones fijadas: Laravel 13, `bambamboole/laravel-oidc` 0.32.0, Livewire 4.4.10 y Flux 2.22. React/Inertia no se agregarán: `resources/js/app.jsx` y el middleware del desafío TOTP actuales sí los usan a través de Lattice, por lo que retirarlos rompería el login existente.

## Diagnóstico

### Integridad multiempresa

- `organization_user` tiene clave compuesta y la migración correctiva incorpora `role` por membresía.
- `organization_application` relaciona aplicaciones habilitadas por organización.
- `application_assignments` fue migrada a UUID propio e índices únicos parciales de PostgreSQL: una concesión global única cuando `organization_id IS NULL` y una concesión única por organización cuando no es NULL. La estructura permite repetir usuario/aplicación en organizaciones diferentes.
- `security_events.organization_id` ya existe y conserva contexto organizacional.
- No se justifica una migración de esquema para corregir estos puntos. Los cambios deben preservar el esquema y sus datos.

### Seguridad

- El alta administrativa y el comando de creación inicial fijaban `email_verified_at` sin confirmar el correo. Además, el modelo no implementaba `MustVerifyEmail`, así que la política de verificación del IdP no podía exigirlo correctamente.
- Al degradar o retirar administradores organizacionales, algunas consultas contaban administradores inactivos. Las comprobaciones y escrituras no estaban serializadas por organización, lo que permitía una carrera al retirar simultáneamente a los administradores restantes.
- La edición global de usuarios sincroniza membresías y estado, y también debe respetar la protección del último administrador activo en cada organización.
- La autorización por ruta ya separa superadministradores de administradores organizacionales y valida la organización antes de entrar al controlador.
- La escritura de auditoría OIDC usa el sink del paquete; las acciones administrativas escriben eventos sin incluir contraseñas o tokens.

### Rendimiento y experiencia

- El dashboard administrativo trae todos los usuarios, organizaciones y aplicaciones. Su paginación/búsqueda en Alpine opera sobre los registros ya descargados y no escala con el tamaño de la base.
- El CRUD administrativo y el panel organizacional usan formularios tradicionales que producen una navegación completa.
- Livewire 4 y Flux están instalados, pero no hay componentes Livewire propios para estas operaciones.
- Se usa React/Inertia en la capa Lattice de autenticación; se conserva por ser parte activa del desafío TOTP. El CRUD administrativo puede migrarse a Livewire sin sustituir esa capa.

### Infraestructura y pruebas

- Docker define Laravel, Nginx, PostgreSQL, Redis y Caddy con healthchecks para las dependencias y volúmenes persistentes. No define procesos separados de worker ni scheduler aunque producción usa Redis para colas.
- Las pruebas propias cubren aislamiento de panel organizacional y asignaciones multiempresa básicas; faltan pruebas de último administrador, correo, CRUD, auditoría y flujo reactivo.
- No se han medido latencias ni consultas en una carga representativa. No se presentan métricas estimadas como resultados.

## Plan de implementación

1. **Integridad multiempresa:** mantener las claves e índices parciales existentes; añadir pruebas de aislamiento y escenarios de múltiples organizaciones antes de cambios futuros de esquema.
2. **Seguridad:** implementar verificación de correo real y proteger el último administrador activo en operaciones concurrentes y ediciones globales; ampliar pruebas de autorización.
3. **Experiencia reactiva:** migrar CRUD y tablas del panel global/organizacional a componentes Livewire 4 y Flux, con paginación en servidor, búsqueda con debounce, validación, carga y confirmación de acciones destructivas. Mantener la lógica de negocio en servicios/controladores reutilizables.
4. **Rendimiento:** medir consultas y tiempos con datos representativos; optimizar relaciones, paginación e índices respaldados por consultas reales.
5. **Pruebas:** ampliar suites feature/unit para multiempresa, permisos, verificación, OIDC y componentes Livewire; ejecutar sobre PostgreSQL de pruebas.
6. **Producción:** incorporar worker/scheduler y revisar healthchecks/logs cuando la configuración de colas y tareas del sistema lo requiera.

Las primeras correcciones se implementan en la etapa 2; no requieren migración de datos.

## Avance de esta revisión

- Se añadió este diagnóstico y se documentó que no hace falta una migración de esquema para la estructura multiempresa actual.
- El modelo `User` ahora implementa `MustVerifyEmail`; las altas administrativas/CLI ya no marcan el correo como verificado y un cambio de correo lo vuelve a invalidar.
- Las operaciones que pueden quitar el último administrador activo bloquean la fila de organización dentro de una transacción y excluyen miembros inactivos del conteo. La edición global de membresías respeta la misma regla.
- Compose ahora incluye worker, scheduler y healthcheck HTTP para Nginx; `oidc:prune` se agenda cada hora.
- Verificación ejecutada: `php artisan test` pasó con 8 pruebas y 16 assertions; `php artisan schedule:list` muestra la poda horaria; `docker compose config --quiet` finalizó sin errores de configuración (Docker emitió advertencias de acceso a su archivo global de configuración local).
- Pendiente: el panel administrativo aún carga colecciones completas y usa búsqueda/paginación de cliente; las operaciones CRUD del panel global y organizacional todavía causan navegación tradicional. Esta etapa requiere componentes Livewire con paginación en servidor y formularios reactivos, preservando los servicios y validaciones actuales. Aún no hay medición de rendimiento con volumen representativo.
