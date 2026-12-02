# Identity Portal

Proveedor de identidad OIDC y portal de aplicaciones en Laravel 13. Está preparado para ejecutarse en Docker sobre un servidor Oracle Linux, con PostgreSQL, Redis, Nginx y HTTPS automático mediante Caddy.

## Incluye

- Login del paquete `bambamboole/laravel-oidc` con MFA TOTP obligatorio y códigos de recuperación.
- UUID como identificador de usuario; los tokens publican el UUID como `sub`.
- Claims OIDC `email`, `given_name` y `family_name`. El `amr` lo genera el motor de autenticación a partir de los factores realmente completados.
- Rechazo de usuarios desactivados durante los flujos de login/autorización.
- Portal con accesos por usuario y panel de administración para usuarios, organizaciones, aplicaciones y asignaciones.
- Registro en PostgreSQL de eventos de autenticación, tokens y administración.
- Docker Compose con persistencia para PostgreSQL, Redis y certificados TLS de Caddy.

## Requisitos del servidor

- Oracle Linux 9 o compatible, Docker Engine y Docker Compose v2.
- DNS del dominio apuntando al servidor; puertos TCP 80 y 443 accesibles para Caddy.
- Un valor largo y aleatorio para `APP_KEY` y `DB_PASSWORD`.

## Arranque

1. Copia `.env.example` a `.env` y cambia `APP_DOMAIN`, `APP_URL` y `OIDC_ISSUER` por el dominio real. Define `APP_KEY` y `DB_PASSWORD`.
2. Construye y levanta los contenedores:

   ```bash
   docker compose up -d --build
   ```

3. Ejecuta las migraciones y genera la clave inicial de firma OIDC:

   ```bash
   docker compose exec app php artisan migrate --force
   docker compose exec app php artisan oidc:rotate-keys --if-missing
   ```

4. Crea el primer administrador. Se solicitarán nombre, apellido y contraseña en forma interactiva:

   ```bash
   docker compose exec app php artisan identity:user admin@tuempresa.cl --admin
   ```

5. Entra al dominio, inicia sesión y completa el enrolamiento TOTP. Los accesos a las aplicaciones se agregan desde **Administración**.

El archivo `.env` se carga al contenedor Laravel; no lo subas al control de versiones. En Oracle Linux, configura SELinux y el firewall según la instalación de Docker y limita el acceso SSH al host. Conserva las copias de seguridad de PostgreSQL y protege el volumen persistente de Caddy.

## Alta de aplicaciones y accesos

En `/admin` un administrador puede crear usuarios y organizaciones, registrar aplicaciones y asignar una aplicación a un usuario. Los usuarios recién creados deben usar MFA antes de poder completar el login. Las contraseñas deben tener al menos 12 caracteres.

## Endpoints OIDC

Las rutas las registra el paquete OIDC. Consulta el documento de descubrimiento en:

```text
https://<APP_DOMAIN>/.well-known/openid-configuration
```

El `issuer` se fija con `OIDC_ISSUER`; las URLs publicadas en discovery salen de ese valor. Mantén deshabilitado el registro dinámico de clientes (`OIDC_DCR_ENABLED=false`) y registra clientes de confianza de manera administrativa.

## Inchcape / Dealer Portal

El proveedor emite OIDC y completa MFA antes de crear la sesión federada. Los claims de nombre y correo están conectados al modelo de usuario y `amr` refleja los factores verificados por el paquete. Antes de una integración real, Inchcape debe confirmar que acepta este proveedor, el perfil OIDC, `acr`/`amr`, los algoritmos, los endpoints y el flujo de logout. SAML no está implementado en esta primera entrega.

## Desarrollo local

El flujo soportado es Docker Compose para que PostgreSQL, Redis y el runtime coincidan con el despliegue. Laravel 13 requiere PHP 8.3 o posterior; `laravel-oidc` requiere PHP 8.4, sodium, PostgreSQL/SQLite compatible y HTTPS en ambientes publicados. Si ejecutas Composer con PHP de XAMPP, habilita `extension=sodium` en `php.ini`.
