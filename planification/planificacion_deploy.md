# Planificación de Deploy — HalfyShop

Última actualización: 2026-05-06

---

## Fase 1 — Preparar el código ✅ COMPLETADA

- [x] Tests pasando (186/186)
- [x] Commit y push en `main`
- [x] Página under construction (MaintenanceModeListener)
- [x] Thumbnails eliminados — solo imagen completa (1400px)
- [x] `.user.ini` en `public/` para OPcache validate_timestamps

---

## Fase 2 — Preparar el servidor ✅ COMPLETADA (dev.annapownall.com)

- [x] Subdominio `dev.annapownall.com` creado en Plesk
- [x] PHP 8.3.30 con FPM+Nginx configurado
- [x] BD MariaDB `HalfyShop` creada con usuario dedicado
- [x] `/dev.annapownall.com/shared/app/.env.local` creado con todas las variables
- [x] Document root → `/dev.annapownall.com/app/public`
- [x] Repositorio GitHub conectado en Plesk Git

> `dev.annapownall.com` queda como está. Ya no es el objetivo del deploy.

---

## Fase 3 — Deploy en `annapownall.com` ⏳ PENDIENTE

### Contexto

- WordPress está actualmente en `annapownall.com` — no borrarlo hasta go-live
- La BD `HalfyShop` que ya existe en el servidor se reutiliza (tiene datos del sync BigCartel)
- Acceso SSH disponible al servidor
- El under construction se activa solo al desplegar (el listener está en el código)

### Pasos

- [ ] En Plesk: conectar repo GitHub a `annapownall.com` → código en `annapownall.com/app/`
- [ ] Cambiar document root de `annapownall.com` → `annapownall.com/app/public/`
- [ ] Crear `.env.local` en el servidor (ver variables abajo)
- [ ] Instalar vendor: Plesk PHP Composer → `annapownall.com/app/`
- [ ] Por SSH: ejecutar migrations
  ```bash
  /opt/plesk/php/8.3/bin/php /annapownall.com/app/bin/console doctrine:migrations:migrate --no-interaction --env=prod
  ```
- [ ] Por SSH: warmup cache
  ```bash
  /opt/plesk/php/8.3/bin/php /annapownall.com/app/bin/console cache:warmup --env=prod
  ```
- [ ] Verificar que `annapownall.com` muestra el under construction
- [ ] Activar SSL (Let's Encrypt) en Plesk para `annapownall.com`
- [ ] Probar login admin en `annapownall.com/admin/login`

### Variables `.env.local` para producción

```
APP_ENV=prod
APP_SECRET=<generar aleatorio>
DATABASE_URL="mysql://<user>:<pass>@127.0.0.1:3306/HalfyShop?serverVersion=mariadb-5.5.68&charset=utf8mb4"
ADMIN_PASSWORD_HASH=<hash generado con security:hash-password>
BIGCARTEL_FEED_URL=https://annapownall.bigcartel.com/products.xml
CONTACT_EMAIL=<email de Anna>
MAXMIND_ACCOUNT_ID=<Account ID de la cuenta gratuita de MaxMind>
MAXMIND_LICENSE_KEY=<License key de MaxMind>
```

### Estadísticas de visitas

- [ ] Ejecutar migrations (crea `page_views` y `artwork_interactions`)
- [ ] Crear cuenta gratuita en https://www.maxmind.com/en/geolite2/signup → generar license key → añadir las dos variables `MAXMIND_*` al `.env.local`
- [ ] Descargar la base de países por primera vez:
  ```bash
  /opt/plesk/php/8.3/bin/php /annapownall.com/app/bin/console app:analytics:update-geoip --env=prod
  ```
- [ ] Tarea programada en Plesk (semanal, p. ej. lunes 04:00), mismo comando
- Purga manual si algún día hace falta: `bin/console app:analytics:purge --older-than="-24 months" --force`
- Ojo: `.user.ini` solo aplica a la web (PHP-FPM). En consola/tareas programadas añadir
  `-d date.timezone=Europe/Madrid` al comando PHP si importa la hora exacta (en la purga apenas importa).
- [ ] Comprobar que PHP-FPM usa la hora de Madrid (`date.timezone` en `public/.user.ini`): la hora de la última
  visita en `/admin/estadisticas` debe coincidir con la hora real. Si sale desplazada 1–2 h, `.user.ini` no se
  está leyendo → configurarlo en Plesk → *Configuración de PHP* → `date.timezone = Europe/Madrid`
- [ ] Tras unas visitas, comprobar en `/admin/estadisticas` que salen países y visitantes distintos
  (si todos salen con el mismo país o 1 visitante → la IP real no llega a PHP, revisar `trusted_proxies`)
- Sin cookies ni IPs guardadas → no hace falta banner. Añadir una línea en la política de privacidad.
- Mientras el modo mantenimiento esté activo, el público no ve páginas → no habrá estadísticas.

---

## Fase 4 — Go live ⏳ PENDIENTE (cuando Anna dé el OK)

- [ ] Quitar `MaintenanceModeListener` (o desactivarlo con un parámetro de entorno)
- [ ] Verificar que el sitio público carga correctamente
- [ ] WordPress: ya no se sirve (document root cambiado) — se puede borrar

---

## Resultado esperado tras Fase 3

| URL | Qué ve |
|---|---|
| `annapownall.com` | Página under construction |
| `annapownall.com/admin` | Panel de gestión de Anna |
| `dev.annapownall.com` | Queda como está, sin uso activo |

---

## Notas

- **MariaDB**: el DATABASE_URL debe usar `serverVersion=5.5.68` (sin prefijo `mariadb-` — el prefijo activa MariaDBSchemaManager que consulta `CHECK_CONSTRAINTS`, inexistente en MariaDB 5.5)
- **OPcache CLI**: al compilar el container via `cache:warmup`, usar `-d opcache.enable_cli=0` para evitar que OPcache del CLI sirva clases viejas. Comando completo:
  ```bash
  rm -rf /annapownall.com/app/var/cache/prod/
  APP_ENV=prod /opt/plesk/php/8.3/bin/php -d opcache.enable_cli=0 /annapownall.com/app/bin/console cache:warmup
  ```
- **OPcache FPM**: si tras el warmup sigue el 500, crear `/annapownall.com/app/public/r.php` con `<?php opcache_reset(); echo "done";`, acceder vía web y borrarlo.
- **Imágenes**: al migrar de dev a prod, copiar `uploads/artworks/` al nuevo servidor si hay imágenes subidas manualmente. Las del sync de BigCartel se regeneran con el comando de sync.
- **Deployer**: descartado. Se usa Plesk Git nativo + SSH manual para migrations.
