# Guía de arquitectura y seguridad

## Límites del sistema

- Este producto es un proveedor de identidad y portal propio en Laravel 13; no incorporar Keycloak.
- Delegar los endpoints y la emisión/verificación de tokens a `bambamboole/laravel-oidc`. No implementar OAuth 2.1 u OpenID Connect a mano.
- Conservar las versiones compatibles fijadas por `composer.lock`. La versión verificada al iniciar el proyecto es `bambamboole/laravel-oidc` 0.32.0, Laravel 13 y PHP 8.4.
- Mantener los módulos de identidad, organizaciones, seguridad/auditoría y portal separados. Las decisiones de protocolo pertenecen al paquete; las reglas de negocio, a `app/Modules` y servicios de aplicación.

## Autenticación

- Exigir MFA en todo login interactivo con `OIDC_AUTH_MFA=always`. No emitir sesión/token de autorización hasta que el motor del paquete complete TOTP o un factor admitido.
- No fabricar ni fijar `amr`. El paquete debe registrar y emitir los métodos que completó la sesión. Si cambia la política de factores, revisar `amr`, `acr` y el flujo de autorización.
- Mantener TOTP y códigos de recuperación del paquete. No guardar secretos TOTP, contraseñas ni códigos de respaldo en logs propios.
- Preservar UUID en el modelo y migración de `users`; las migraciones OIDC esperan referencias UUID.
- Mantener registro abierto y registro dinámico de clientes desactivados. Crear cuentas y clientes mediante procesos administrativos explícitos.
- Los usuarios deben implementar `MustVerifyEmail` cuando `OIDC_AUTH_EMAIL_VERIFICATION_REQUIRED=true`; no asignar `email_verified_at` desde flujos de alta sin comprobar el correo. Si cambia el correo, volver a exigir verificación.
- Usar las rutas de logout/revocación del paquete para cerrar sesiones OIDC; no reemplazarlas con un simple borrado de la sesión web.
- Exigir para contraseñas nuevas al menos 12 caracteres, mayúsculas y minúsculas, números y símbolos, tanto en operaciones administrativas como en flujos OIDC. Los generadores del navegador deben usar `crypto.getRandomValues`; nunca registrar ni persistir la contraseña en texto claro.
- La sección de perfil debe delegar el cambio de contraseña y la gestión de factores MFA en las rutas y políticas de `bambamboole/laravel-oidc`; no duplicar esos flujos en controladores propios.

## Organizaciones y portal

- Diseñar las relaciones para varios concesionarios: usuarios pueden pertenecer a varias organizaciones y los permisos de aplicación pueden estar limitados a una organización.
- Toda consulta administrativa debe quedar delimitada por el rol y, cuando corresponda, la organización del actor. No confiar en identificadores recibidos del navegador sin validar pertenencia.
- El portal solo muestra aplicaciones activas asignadas al usuario. Las URLs de aplicaciones publicadas deben usar HTTPS.
- Reservar `users.role = superadmin` para la administración de toda la plataforma; `member` es una cuenta regular. El rol `admin` en `organization_user` solo administra esa organización y no concede acceso a `/admin`.
- Habilitar aplicaciones por organización en `organization_application`. Un registro de `application_assignments` con `organization_id` limita el acceso a esa organización; `organization_id = NULL` representa una asignación global explícita.
- Los administradores organizacionales solo pueden gestionar miembros, roles y accesos de su propia organización. Mantener al menos un administrador activo en cada organización.
- Al migrar asignaciones existentes, conservar su organización y crear la habilitación correspondiente; mapear el antiguo rol global `admin` a `superadmin`. La reversión debe detenerse si las asignaciones múltiples no caben en el esquema anterior.

## Panel administrativo reactivo

- Mantener Livewire 4 y Flux UI para CRUD administrativo; conservar React/Inertia en las rutas de autenticación que dependen de Lattice.
- Cada componente debe volver a autorizar al actor en servidor en render y acciones. Los identificadores de organización recibidos por componentes organizacionales deben estar bloqueados y las consultas de miembros, aplicaciones y asignaciones deben filtrar por esa organización.
- Paginar, buscar, filtrar y ordenar en PostgreSQL; permitir solo columnas de ordenamiento y tamaños de página conocidos. No cargar catálogos completos en el controlador del dashboard.
- Delegar escrituras globales a servicios de `app/Modules/Administration`; registrar auditoría en la misma transacción que la mutación cuando corresponda.
- Conservar los índices únicos parciales de asignaciones globales y organizacionales. No editar migraciones históricas para esta interfaz ni asumir que SQLite reproduce su comportamiento.
- Mantener la protección del último administrador activo bajo bloqueo transaccional de la fila de organización.

## Auditoría, sesiones y recuperación

- Persistir en PostgreSQL los eventos OIDC y las acciones administrativas, con actor, evento, resultado, fecha, dirección IP y contexto mínimo.
- No registrar contraseñas, secretos, tokens completos, códigos TOTP ni códigos de recuperación.
- Usar el motor del paquete para recuperación de contraseña, MFA y sesiones. Configurar un transporte SMTP real antes de producción; el transporte `log` solo sirve para desarrollo.
- Mantener sesiones Laravel en Redis y sesiones OIDC en las tablas del paquete; aplicar expiración, revocación y rotación de claves antes de publicar.
- Mantener un worker para `QUEUE_CONNECTION=redis` y programar `oidc:prune` de forma periódica para limpiar contextos, sesiones, códigos y tokens vencidos.

## Federación externa

- Inchcape debe aprobar el proveedor y confirmar endpoints, algoritmo, claims, `sub`, `acr`, `amr`, MFA, logout, scopes y tiempos de sesión antes de producción.
- No dar por aceptada la integración porque el paquete implemente OIDC. SAML queda fuera de alcance hasta que se solicite y valide explícitamente.

## Cambios de datos e infraestructura

- Antes de alterar migraciones OIDC o columnas UUID, comprobar referencias y compatibilidad PostgreSQL.
- No almacenar secretos en el repositorio. `.env` es local; cambiar `APP_KEY`, credenciales y dominio por entorno.
- Mantener PostgreSQL y Redis fuera de puertos públicos. Publicar solo el proxy HTTPS y conservar sus volúmenes cifrados/resguardados.
