# Estadísticas de visitas — Planificación

## Estado
Implementado en la rama `estadisticas` (2026-12-18). Pendiente de revisión y commit.

### Cambios respecto al plan durante la implementación
- **Producción es MariaDB 5.5** (sin CTEs ni funciones de ventana). En vez de calcular la primera página
  de cada visitante en las consultas, se guarda al escribir: columna `page_views.is_landing`.
  Tests de integración verificados contra un contenedor `mariadb:5.5`.
- Endpoint de eventos: `POST /{_locale}/e` (las rutas públicas llevan prefijo de idioma).
- La descarga de GeoLite2 usa la API nueva de MaxMind: necesita `MAXMIND_ACCOUNT_ID` + `MAXMIND_LICENSE_KEY`.
- Sin retención automática: `app:analytics:purge <fecha>` manual.
- Al pulsar un día del gráfico se filtra a ese día y se ve por horas (sin parámetro extra).
- **Orígenes simplificados** (decidido 2026-12-18): solo Instagram tiene detección especial. El resto de redes
  (Pinterest, TikTok, Facebook…) aparecen como «Otras webs» con su dominio en «Webs de procedencia».
  Fuentes: `instagram`, `search`, `referral`, `internal`, `direct`.
- Rango máximo en el admin: 366 días.
- Nombres de país en español con `symfony/intl` (el ICU del servidor puede no traerlos).
- `date.timezone=Europe/Madrid` en `public/.user.ini` (el día del hash y el gráfico por horas dependen de ello).

---

## Objetivo

Que la clienta vea en el backoffice:
- Cuánta gente visita la web (visitas y visitantes únicos por día)
- **De dónde vienen**, con foco en **Instagram** (¿los reels traen tráfico?)
- Desde qué país
- Qué páginas ven y con qué dispositivo

Sin servicios externos, **sin cookies** y **sin guardar IPs** → no hace falta banner de consentimiento
(solo una mención en la política de privacidad).

---

## Decisiones de diseño

### 1. Captura en servidor, no con JS
Un listener de `kernel.terminate` registra la visita **después** de enviar la respuesta
(PHP-FPM hace `fastcgi_finish_request`), así que no ralentiza la página.

Se registra solo si:
- Es main request, método `GET`, respuesta `200` con `Content-Type: text/html`
- La ruta no empieza por `/admin`, `/_`, `/uploads`, ni es un asset
- El usuario no es `ROLE_ADMIN` (la clienta no se cuenta a sí misma)
- El User-Agent no es un bot (lista de patrones: `bot|crawl|spider|slurp|facebookexternalhit|preview|curl|wget|python|headless|lighthouse`…)
- No es un prefetch (`Purpose: prefetch` / `Sec-Purpose: prefetch`)

> Las páginas vistas se capturan en servidor. Las interacciones dentro de la página
> (abrir una obra, pulsar "Ver en tienda") no generan petición al servidor → ver punto 8.

### 2. Visitante único sin cookies
`visitorHash = sha256(APP_SECRET + fecha_del_día + IP + User-Agent)`
- Cambia cada día → no se puede seguir a nadie entre días
- La IP **nunca se guarda**
- Permite contar visitantes únicos por día y agrupar las páginas de una misma visita

### 3. Detección de origen (`TrafficSource`)
Se evalúa en este orden, gana la primera que encaja:

| Señal | Ejemplo | Fuente |
|---|---|---|
| User-Agent del navegador in-app | contiene `Instagram` | `instagram` |
| User-Agent in-app de Facebook | `FBAN` / `FBAV` | `facebook` |
| Referer host | `l.instagram.com`, `instagram.com` | `instagram` |
| Referer host | `google.*`, `bing.com`, `duckduckgo.com` | `search` |
| Referer host | otro dominio externo | `referral` (se guarda el host) |
| Referer del propio dominio | — | `internal` |
| Nada | — | `direct` |

**El User-Agent del navegador interno de Instagram es la señal clave**: aunque Instagram no
mande referer, su navegador in-app se identifica en el UA. Así se detecta el tráfico de
Instagram sin que la clienta tenga que hacer nada.

**Origen general, no solo Instagram**: se guarda siempre el `referrer_host` para poder
desglosar (`google.es`, `facebook.com`, `pinterest.com`, el blog que la enlazó…).
Se añaden más redes al resolver: `pinterest`, `tiktok`, `whatsapp`, `youtube`, `x/twitter`.

**El referer no llega siempre** — por eso la detección de Instagram no depende solo de él:
- Escribir la URL a mano, favoritos, QR → sin referer (`direct`)
- Enlaces abiertos desde apps (WhatsApp, Telegram, email, a veces Instagram) → normalmente sin referer
- Webs con `Referrer-Policy: no-referrer` → sin referer
- Lo habitual hoy: solo llega el dominio (`https://www.google.com/`), no la página exacta

Por eso `direct` siempre será un cajón algo inflado: incluye gente que viene de apps
que no se identifican.

**Atribución por visita**: el origen solo se conoce en la primera página. En las consultas,
el origen de una visita es el de **la primera página vista ese día por ese `visitorHash`**.

### 4. País
- Base de datos **MaxMind GeoLite2 Country** (gratis, requiere cuenta y license key)
- Librería `geoip2/geoip2` vía composer
- Fichero `.mmdb` en `var/geoip/GeoLite2-Country.mmdb` (fuera de git)
- Comando `app:analytics:update-geoip` que lo descarga con `MAXMIND_LICENSE_KEY`.
  Tarea programada en Plesk: semanal
- No hay Cloudflare delante de `www.annapownall.com` (verificado: responde nginx directo, sin cabeceras `cf-*`),
  así que MaxMind es necesario
- Si no hay base o falla → `country = null` ("Desconocido"). **Nunca rompe la petición**

### 5. Dispositivo
Clasificación simple por UA: `mobile` / `tablet` / `desktop`. Sin librería externa.

### 6. IP real del visitante
Verificado: el dominio está configurado en Plesk con **PHP-FPM servido por nginx** (sin Apache
detrás), y no hay Cloudflare ni CDN. nginx pasa la petición directamente a PHP-FPM, así que
`REMOTE_ADDR` debería ser la IP real del visitante → **no hace falta `trusted_proxies`**.

Comprobación rápida en el deploy: revisar las primeras filas de `page_views` y confirmar que
hay `visitor_hash` distintos y países variados.

Si fallara, solo afectaría a **visitantes únicos** (todos con el mismo hash) y **país**
(el del servidor). El **origen** no se ve afectado: sale del User-Agent y el referer, no de la IP.

### 7. Retención
Sin límite por defecto: los datos son anónimos (sin IP, hash diario), así que no hay
obligación legal de borrarlos, y el volumen esperado es pequeño (decenas de miles de filas/año).
Se deja el comando `app:analytics:purge --older-than=...` por si algún día hace falta,
pero sin tarea programada.

### 8. Interacciones con las obras (JS)
Al pulsar una obra en la galería se abre **GLightbox** (JS, sin cargar página nueva), y la imagen
la sirve nginx directamente → PHP no se entera. Para saber qué obras abre la gente hace falta un
pequeño JS que avise al servidor.

Eventos:
- `artwork_opened` → se abre una obra en el lightbox (incluye pasar a la siguiente con las flechas)
- `shop_clicked` → pulsa "Ver en tienda" (va a Big Cartel) → **intención de compra**

Implementación:
- `data-artwork-id` en `_artwork_card.html.twig`
- Hook en los eventos de GLightbox (`slide_changed`) y click en `.lb-shop-link`
- `navigator.sendBeacon('/e', {type, artworkId})` → no bloquea, funciona aunque se salga de la página
- Endpoint `POST /e`: solo acepta tipos conocidos y `artworkId` existente, filtra bots y admin,
  calcula el mismo `visitorHash` → el evento hereda el origen de la visita (ej: "abierta por alguien que vino de Instagram")
- Se ignora un mismo evento repetido (mismo hash + tipo + obra) en < 30 s

---

## Modelo

### Dominio — `src/Domain/Analytics/`
```
Entity/PageView.php              # id, occurredOn, path, source, referrerHost,
                                 # countryCode, device, visitorHash
ValueObject/PageViewId.php
ValueObject/TrafficSource.php    # enum: instagram, facebook, search, referral, internal, direct, other
ValueObject/DeviceType.php       # enum: mobile, tablet, desktop
ValueObject/VisitorHash.php
Service/TrafficSourceResolver.php  # lógica pura de la tabla de arriba
Service/BotDetector.php
Service/DeviceDetector.php
Repository/PageViewRepository.php  # save(PageView), deleteOlderThan(DateTimeImmutable)
Entity/ArtworkInteraction.php      # id, occurredOn, type, artworkId, visitorHash
ValueObject/InteractionType.php    # enum: artwork_opened, shop_clicked
Repository/ArtworkInteractionRepository.php
```

### Tabla `page_views`
| columna | tipo |
|---|---|
| id | varchar(36) PK |
| occurred_on | timestamp |
| path | varchar(500) |
| source | varchar(20) |
| referrer_host | varchar(255) null |
| country_code | char(2) null |
| device | varchar(10) |
| visitor_hash | char(64) |

Índices: `(occurred_on)`, `(visitor_hash, occurred_on)`.

### Tabla `artwork_interactions`
| columna | tipo |
|---|---|
| id | varchar(36) PK |
| occurred_on | timestamp |
| type | varchar(20) |
| artwork_id | varchar(36) |
| visitor_hash | char(64) |

Índices: `(occurred_on)`, `(artwork_id, type)`. Sin FK a `artworks`: si se borra una obra,
sus estadísticas se conservan (en la tabla se mostraría "obra eliminada").

### Aplicación — `src/Application/Analytics/`
```
RecordPageView/RecordPageViewCommand.php   # datos crudos de la request (sin IP: llega ya el hash)
RecordPageView/RecordPageViewService.php
GetStats/GetStatsQuery.php                 # from, to
GetStats/GetStatsService.php               # devuelve StatsDto
GetStats/StatsDto.php
Shared/GeoIpLocator.php                    # interfaz: countryFor(string $ip): ?string
Shared/AnalyticsReadModel.php              # interfaz de consultas agregadas
PurgePageViews/PurgePageViewsService.php
```

`RecordPageViewService::execute()`:
```php
public function execute(RecordPageViewCommand $command): void
{
    $source   = $this->resolveSource($command);
    $pageView = $this->buildPageView($command, $source);
    $this->save($pageView);
}
```

### Infraestructura
```
Http/EventListener/PageViewListener.php          # kernel.terminate, filtros, calcula hash y país
Persistence/Doctrine/DoctrinePageViewRepository.php
Persistence/Doctrine/DbalAnalyticsReadModel.php  # SQL agregado con DBAL (GROUP BY, DISTINCT)
Geo/MaxMindGeoIpLocator.php
Console/UpdateGeoIpDatabaseCommand.php
Console/PurgePageViewsCommand.php
Http/Controller/Admin/AdminStatsController.php
Http/View/admin/stats/index.html.twig
```
+ alias en `services.yaml` para `PageViewRepository`, `GeoIpLocator`, `AnalyticsReadModel`.
+ migración en `src/Infrastructure/Shared/Persistence/Doctrine/Migrations/`.

---

## Pantalla del backoffice — `/admin/estadisticas`

Nueva entrada "Estadísticas" en la nav del admin.

- **Selector de rango**: dos campos de fecha *desde* / *hasta* que elige la clienta.
  **Por defecto: últimos 7 días** (hoy incluido). Atajos: Hoy · Ayer · 7 días · 30 días.
  Validación: *desde* ≤ *hasta*, *hasta* ≤ hoy. Si el rango es de 1 día, el gráfico pasa a ser por horas.
- **KPIs**: visitas · visitantes únicos · % de visitantes desde Instagram · páginas por visita
- **Gráfico por día** (barras apiladas: Instagram vs resto). SVG generado en Twig, sin librerías JS
- **Vista por horas** al pulsar un día → para ver el pico justo después de publicar un reel
- **Tablas**:
  - Origen (instagram, google, facebook, pinterest, direct…) con desglose por dominio de referencia
  - **Obras más abiertas** (miniatura + título + veces abierta + visitantes)
  - **Clics a "Ver en tienda"** por obra
  - Países
  - Páginas más vistas
  - Dispositivos

---

## Pasos de implementación

### Paso 1 — Dominio + tests unitarios
VOs, enums, `PageView`, `TrafficSourceResolver`, `BotDetector`, `DeviceDetector`.
Tests, ej.:
- `test_resolve_source__when_user_agent_is_instagram_in_app__should_be_instagram`
- `test_resolve_source__when_referer_is_own_domain__should_be_internal`
- `test_detect_bot__when_user_agent_is_googlebot__should_return_true`
- `test_detect_device__when_user_agent_is_iphone__should_be_mobile`

### Paso 2 — Persistencia
Entidad mapeada, migración, `DoctrinePageViewRepository`, `DbalAnalyticsReadModel`.
Tests de integración del read model (con `IntegrationTestCase`):
- `test_visitors_by_source__when_visitor_lands_from_instagram_then_browses__should_attribute_whole_visit_to_instagram`
- `test_daily_visitors__when_same_hash_visits_twice__should_count_once`

### Paso 3 — Aplicación
`RecordPageViewService`, `GetStatsService`, `PurgePageViewsService` + tests unitarios.

### Paso 4 — Captura
`PageViewListener` + `MaxMindGeoIpLocator` + comando de update de GeoIP.
Tests del listener: no registra admin, bots, `/admin`, no-HTML, no-200; registra visita normal.

### Paso 4b — Interacciones
`ArtworkInteraction`, endpoint `POST /e`, JS en el layout `custom` con GLightbox.
Tests: endpoint rechaza tipo desconocido, obra inexistente, bots y duplicados en < 30 s.

### Paso 5 — Backoffice
Controller, template, entrada en nav.

### Paso 6 — Comandos
`app:analytics:purge` (manual). Documentar la tarea programada de GeoIP en `planificacion_deploy.md`.

### Paso 7 — Tests completos y revisión
```bash
docker compose exec -T php-cli php bin/phpunit
```
Reviewer → avisar al usuario → commit con su OK.

---

## Tareas fuera del código (para la clienta / deploy)

- [ ] Crear cuenta gratuita en MaxMind y generar license key → `MAXMIND_LICENSE_KEY` en `.env.local` del servidor
- [ ] Tras el deploy, comprobar que `page_views` tiene hashes y países distintos
- [ ] Tarea programada en Plesk: update GeoIP (semanal)
- [ ] Añadir párrafo en la política de privacidad: analítica propia, sin cookies, sin guardar IPs
- [ ] Recordarle que Instagram Insights (cuenta profesional) muestra por reel las visitas al perfil
      y los toques en el enlace externo → complementa estos datos

---

## Limitaciones a tener claras

- **No se puede atribuir una visita a un reel concreto automáticamente**: los reels no tienen
  enlaces clicables. Lo que sí sabremos: cuánta gente llega desde Instagram (UA in-app + referer)
  y si hay picos tras publicar. La clienta lo cruza con lo que haya publicado.
- La detección de bots por UA no es perfecta; algún bot "disfrazado" se colará.
- Dos peticiones simultáneas del mismo visitante (doble toque, dos pestañas a la vez) pueden marcar dos
  "primeras páginas" → ese visitante cuenta doble. Raro con este tráfico; aceptado.
- Safari en iPad moderno se identifica como Mac → cuenta como "Ordenador".
- Facebook in-app sin referer cuenta como «Directo» (no se usa).
- El conteo de visitantes únicos es por día (por diseño, para no rastrear a nadie).
- Si la venta se cierra en Big Cartel, la conversión se ve allí, no aquí.

---

## Preguntas abiertas

1. ¿El tema `custom` y el `default` comparten algo de cabecera? (No afecta: la captura es en servidor.)
UTM descartado: la clienta no lo necesita (decidido 2026-12-18).
