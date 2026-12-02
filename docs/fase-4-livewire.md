# Fase 4: panel administrativo con Livewire y Flux

## Decisiones

- Livewire 4 y Flux UI ya estaban instalados, por lo que se reutilizan sin agregar dependencias.
- La autenticación continúa bajo las páginas React/Inertia requeridas por Lattice. Esta fase solo cambia las pantallas administrativas.
- Los componentes vuelven a comprobar el superadministrador o la membresía administrativa en cada render y acción. Los IDs de organización del componente organizacional están bloqueados durante la hidratación.
- Los listados de usuarios, organizaciones, aplicaciones y accesos se consultan con paginación PostgreSQL, filtros y búsqueda en servidor. Se cargan relaciones requeridas por página con eager loading.
- No se añadieron ni alteraron migraciones. Se mantienen los índices únicos parciales PostgreSQL de asignaciones globales y organizacionales; las mutaciones de acceso se hacen dentro de transacciones.
- El panel organizacional limita cada lectura y escritura al ID recibido y comprobado en servidor. La búsqueda de usuarios disponibles solo ofrece cuentas activas sin organización, para no enumerar miembros de otras empresas.
- Los servicios `UserAdministration`, `CatalogAdministration` y `AssignmentAdministration` centralizan las escrituras globales y conservan validación, auditoría y la protección del último administrador. La administración organizacional bloquea la fila de organización al cambiar roles o retirar miembros, y vuelve a validar que quede otro administrador activo.
- Las acciones destructivas de acceso piden confirmación en el cliente, pero la autorización y la pertenencia se vuelven a verificar en servidor.

## Componentes

| Módulo | Componente | Operaciones |
| --- | --- | --- |
| Usuarios globales | `admin.users.index` | Buscar, filtrar, ordenar, paginar, crear, editar y suspender/reactivar |
| Organizaciones globales | `admin.organizations.index` | Buscar, filtrar, ordenar, paginar, crear y editar aplicaciones habilitadas |
| Aplicaciones globales | `admin.applications.index` | Buscar, filtrar, ordenar, paginar, registrar y editar |
| Asignaciones globales | `admin.assignments.index` | Buscar, filtrar por alcance, paginar, asignar y revocar |
| Miembros y accesos organizacionales | `organization-admin.index` | Buscar, filtrar, ordenar y paginar miembros; agregar cuentas sin organización; cambiar rol; retirar miembro; asignar y revocar aplicaciones |

Los formularios utilizan modales Flux, muestran errores de validación junto a sus campos y deshabilitan el envío mientras Livewire procesa la acción. Las listas se actualizan con la respuesta parcial del componente.

## Rendimiento y medición

El dashboard ya no materializa todos los usuarios, organizaciones o aplicaciones para contar indicadores. Cada tabla pagina en PostgreSQL y usa consultas `ILIKE` para búsquedas sin distinguir mayúsculas. Los paneles cargan únicamente las relaciones mostradas. No se agregaron índices a ciegas ni se cambiaron esquemas.

No había una medición comparable de latencia/consultas anterior a la migración en el repositorio. Por eso no se atribuye una mejora numérica; se debe medir en el entorno de despliegue con datos representativos y Laravel Telescope/Query Log antes de dimensionar índices adicionales.

## Pruebas

Las pruebas de la fase usan PostgreSQL `identity_test` conforme a `phpunit.xml`. Cubren CRUD Livewire, validaciones, permisos globales, último superadministrador, aislamiento de organizaciones, manipulación de IDs y alcance de asignaciones. Las pruebas no sustituyen una prueba de concurrencia multi-proceso; la protección concurrente se basa en bloqueo transaccional de filas y en los índices parciales existentes.
