# Primer Piso — sitio + CRM

Sitio público de [primerpiso.ar](https://primerpiso.ar) con el mismo contenido que la versión en Framer, y un CRM propio en `/crm` para gestionar clientes, consultas, presupuestos y seguimientos.

PHP 8.1+ y MySQL (Hostinger compartido). Sin frameworks ni dependencias.

## Qué incluye

**Sitio público**
- Inicio, Pisos, Exteriores, Revestimientos de interior, Obras, Showroom, Nosotros, Profesionales, Preguntas frecuentes y Contacto, con las mismas URLs que el sitio actual.
- Catálogo de ~150 productos en `app/content.php` (líneas, colores e imágenes).
- Formulario de contacto que crea la ficha del cliente y la consulta en el CRM, y avisa por mail.
- Página de gracias (`/gracias`) después de cada consulta: formulario de contacto, cotizador (`?via=whatsapp` si sigue por WhatsApp) y pedido de muestras. No se indexa.
- Google Tag Manager (`GTM-WHLWD73B`) y píxel de Meta configurables desde Ajustes. Eventos `whatsapp_click`, `form_submit` y `generate_lead` en el `dataLayer`.
- SEO: títulos y descripciones por página, `sitemap.xml`, datos estructurados de comercio local y FAQ.

**CRM (`/crm`)**
- Tablero: montos en curso, aceptado del mes, conversión, embudo, agenda del día, consultas nuevas y presupuestos sin respuesta.
- Clientes: ficha con datos, etapa, historial, pendientes, presupuestos y consultas.
- Consultas del sitio: bandeja con respuesta por WhatsApp en un clic.
- Presupuestos: ítems desde el catálogo, bonificación, IVA, moneda por ítem (pesos o dólares, con un total por moneda), numeración automática, vista en lista o tablero con arrastre.
- Envío por email o WhatsApp con link para el cliente (`/p/…`), que puede verlo, imprimirlo como PDF y aceptarlo online. El CRM registra cuándo lo abre y cuándo lo acepta.
- Seguimientos: agenda con vencidos, hoy y próximos; seguimiento automático a los N días de enviar.
- Catálogo con precios de referencia, usuarios (administrador y vendedor) y ajustes.

## Instalación en Hostinger

1. hPanel → **Bases de datos → MySQL**: crear base y usuario.
2. Subir el contenido del repo a `public_html` (Git de hPanel o Administrador de archivos).
3. Copiar `config.example.php` como `config.php` y completar base de datos, mail y `app_url`.
4. Abrir `https://primerpiso.ar/install.php`, crear el usuario administrador y **borrar `install.php`**.
5. (Recomendado) Terminal SSH: `php tools/importar-medios.php` para copiar las imágenes y el video de Framer a `assets/media/`. También se puede desde el CRM: Ajustes → Imágenes del sitio.
6. Para que los mails lleguen bien, completar el SMTP de una casilla del dominio (`smtp.hostinger.com`, 465, SSL) y probar desde **CRM → Ajustes → Correo**.

## Publicación automática

Cada cambio en `main` se prueba y, si pasa, se publica en Hostinger (`.github/workflows/publicar.yml`). Sube solo los archivos de `app/`, `assets/`, `index.php` y `.htaccess` que cambiaron; `config.php` y `storage/` (la base del CRM) no se tocan. `version.txt` dice qué versión está publicada.

Necesita el secreto `HOSTINGER_API_TOKEN` en GitHub, con una clave creada en hPanel → API. Si el sitio cambia de dominio, actualizar `HOSTINGER_DOMAIN` en el workflow.

## Desarrollo local

```bash
cp config.example.php config.php   # usar el driver sqlite
php -S 127.0.0.1:8090 index.php
# abrir http://127.0.0.1:8090/install.php
```

## Estructura

```
index.php            router (sitio + CRM)
app/content.php      contenido del sitio y catálogo
app/site.php         páginas públicas, contacto y presupuesto público
app/crm_routes.php   CRM
app/lib/             base de datos, sesión, mails, reglas del CRM
app/views/           plantillas
app/schema/          tablas MySQL y SQLite
assets/              CSS, JS, logo e imágenes
tools/importar-medios.php
```

Desarrollado por Nifty Agency.

## Videos y fotos propias

- Los videos están en `assets/media/pv-<clave>.mp4` con su portada `pv-<clave>.webp`, y se listan en `videos` de `app/content.php`. Cada línea del catálogo elige los suyos con `'videos' => [...]` y sus fotos con `'fotos' => [...]`.
- Formato: H.264 de 720 px de ancho (1280 los horizontales), AAC, con `faststart`. Se cargan recién cuando alguien los toca.
- Las fotos del showroom son `pp-foto-<número>.webp`, con el número de la foto original (`DSC00<número>.jpg`).
