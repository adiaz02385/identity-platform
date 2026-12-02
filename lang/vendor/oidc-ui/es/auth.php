<?php
declare(strict_types=1);

return [
    'login' => [
        'title' => 'Iniciar sesión', 'heading' => 'Inicia sesión en tu cuenta',
        'subtitle' => 'Ingresa tu correo y contraseña para continuar', 'remember' => 'Recordarme',
        'forgot-password' => '¿Olvidaste tu contraseña?', 'no-account' => '¿No tienes una cuenta?', 'sign-up' => 'Registrarse',
        'social' => ['divider' => 'o continúa con', 'google' => 'Continuar con Google', 'apple' => 'Continuar con Apple', 'github' => 'Continuar con GitHub', 'fallback' => 'Continuar con :provider'],
    ],
    'register' => ['title' => 'Crear cuenta', 'heading' => 'Crea una cuenta', 'subtitle' => 'Ingresa tus datos para crear tu cuenta', 'submit' => 'Crear cuenta', 'have-account' => '¿Ya tienes una cuenta?'],
    'forgot-password' => ['title' => 'Recuperar contraseña', 'heading' => '¿Olvidaste tu contraseña?', 'subtitle' => 'Ingresa tu correo y te enviaremos un enlace para restablecerla', 'submit' => 'Enviar enlace de recuperación', 'return' => 'O vuelve a', 'login-link' => 'iniciar sesión'],
    'reset-password' => ['title' => 'Restablecer contraseña', 'heading' => 'Crea una nueva contraseña', 'subtitle' => 'Ingresa una nueva contraseña para tu cuenta.', 'submit' => 'Restablecer contraseña'],
    'update-password' => ['title' => 'Cambiar contraseña', 'heading' => 'Cambia tu contraseña', 'subtitle' => 'Elige una nueva contraseña para tu cuenta.', 'subtitle-expired' => 'Tu contraseña venció. Elige una nueva para continuar.', 'current' => 'Contraseña actual', 'new' => 'Nueva contraseña', 'submit' => 'Cambiar contraseña'],
    'confirm-password' => ['title' => 'Confirmar contraseña', 'heading' => 'Confirma tu contraseña', 'subtitle' => 'Esta es un área segura. Confirma tu contraseña antes de continuar.', 'submit' => 'Confirmar contraseña', 'passkey-label' => 'Confirmar con una llave de acceso', 'passkey-loading' => 'Confirmando…', 'passkey-separator' => 'O confirma con tu contraseña'],
    'two-factor-setup' => ['title' => 'Autenticación multifactor', 'heading' => 'Configura la autenticación multifactor', 'subtitle' => 'Añade un segundo paso para iniciar sesión.', 'subtitle-required' => 'Debes configurar la autenticación multifactor antes de continuar.', 'continue' => 'Continuar'],
    'verify-email' => ['title' => 'Verificación de correo', 'heading' => 'Verifica tu correo electrónico', 'subtitle' => 'Confirma tu dirección de correo con el enlace que te enviamos.', 'resend' => 'Reenviar correo de verificación', 'sent' => 'Enviamos un nuevo enlace de verificación al correo que ingresaste al registrarte.'],
    'two-factor' => ['title' => 'Autenticación multifactor', 'heading' => 'Verifica tu identidad', 'subtitle' => 'Ingresa el código de tu aplicación de autenticación para continuar', 'continue' => 'Continuar', 'code' => 'Código de autenticación', 'recovery-code' => 'Código de recuperación', 'recovery-help' => 'Confirma tu acceso con uno de tus códigos de recuperación.', 'use-recovery' => 'Usar un código de recuperación', 'subtitle-passkey' => 'Verifica tu identidad con una llave de acceso', 'passkey-label' => 'Verificar con una llave de acceso', 'passkey-loading' => 'Verificando…', 'passkey-separator' => 'O usa un código de recuperación', 'use-another' => 'O usa otro método:', 'method' => ['totp' => 'Aplicación de autenticación', 'webauthn' => 'Llave de acceso']],
];
