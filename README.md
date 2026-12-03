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
- Worker de colas Redis y scheduler para depurar registros OIDC expirados.

La aplicación de autenticación es el único método MFA configurable; los códigos de recuperación se mantienen como respaldo. Las llaves de acceso y de seguridad registradas anteriormente ya no se aceptan: quienes solo tengan una llave deberán configurar TOTP en su próximo inicio de sesión.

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

5. Entra al dominio, inicia sesión, confirma el correo desde el paso de verificación y completa el enrolamiento TOTP. Los accesos a las aplicaciones se agregan desde **Administración**.

El worker y el scheduler arrancan como servicios de Compose. El scheduler ejecuta `oidc:prune` cada hora para depurar registros vencidos. Configura SMTP real antes de producción para que las notificaciones de verificación y recuperación lleguen a los usuarios; el mailer `log` del ejemplo es solo para desarrollo. El archivo `.env` se carga al contenedor Laravel; no lo subas al control de versiones. En Oracle Linux, configura SELinux y el firewall según la instalación de Docker y limita el acceso SSH al host. Conserva las copias de seguridad de PostgreSQL y protege el volumen persistente de Caddy.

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

## Desarrollo local con XAMPP

Para desarrollo sin Docker puedes usar PHP 8.4 de XAMPP y un PostgreSQL local. Configura `.env` con `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `OIDC_ISSUER=http://127.0.0.1:8000`, `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=identity`, `DB_USERNAME=postgres` y la contraseña local de PostgreSQL. Mantén `SESSION_DRIVER=file`, `SESSION_SECURE_COOKIE=false`, `CACHE_STORE=file` y `QUEUE_CONNECTION=sync` para no necesitar Redis en desarrollo.

Habilita `extension=sodium` en `D:\xampp\php\php.ini` y confirma que `pdo_pgsql` está activo con `php -m`. Con PostgreSQL iniciado, ejecuta:

```powershell
php artisan migrate --force
php artisan db:seed
npm ci
npm run build
php artisan identity:user admin@tuempresa.cl --admin
php artisan serve --host=127.0.0.1 --port=8000
```

Abre `http://127.0.0.1:8000`. En el primer acceso el administrador debe enrolar TOTP. `.env` está excluido de Git. Para Docker, usa la configuración PostgreSQL/Redis de `.env.example`; la contraseña de desarrollo local no debe reutilizarse en producción.

El seeder crea una organización de ejemplo y las aplicaciones **Dealer Portal** (`https://portal.example.com`) y **BI** (`https://bi.example.com`). Cambia esas URLs desde Administración antes de asignarlas o usarlas.

Laravel 13 requiere PHP 8.3 o posterior; `bambamboole/laravel-oidc` requiere PHP 8.4 y sodium. Los despliegues publicados deben usar HTTPS.
