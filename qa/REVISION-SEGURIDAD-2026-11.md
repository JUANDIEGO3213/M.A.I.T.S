# Revisión de seguridad, rendimiento y dispositivos — M.A.I.T.S (30/11/2026)

Versión revisada: rama `identidad` (PR #9), que es la que está instalada en
`/var/www/html/mesadeayudaITS`. Entorno de referencia: osTicket 1.18.4, PHP 8.1.34,
Apache 2.4.66, MariaDB 11.8.6. Correcciones en la rama `revision`.

Alcance: el código propio de M.A.I.T.S (equipos, reportes, censuras, imágenes,
plantillas y estilos) y los puntos donde toca el núcleo de osTicket. El núcleo de
osTicket no se auditó línea por línea (se revisaron sus avisos de seguridad públicos).

## Hallazgos

| # | Severidad | Dónde | Problema | Estado |
|---|-----------|-------|----------|--------|
| 1 | Alto | Servidor | PHP 8.1 ya no recibe parches de seguridad (fin 31/12/2025); osTicket 1.18.4 pide 8.2–8.4 | Pendiente (ya probado en 8.4/8.5) |
| 2 | Medio | Admin → Configuración → Sistema | "Forzar HTTPS" apagado y certificado autofirmado ("No seguro") | Pendiente (configuración) |
| 3 | Medio | `include/maits/reporte.php` ~132 y ~148 (antes) | Un POST armado con `columnas[0][]` o `formato[]` causaba error 500 (`isset()` con arreglo); `2026-02-31` pasaba como fecha válida (PHP la convierte en 3 de marzo) | Corregido |
| 4 | Medio | `scp/censuras.php` 66 (antes) | `intval()` de un arreglo da 1: `ids[][]=…` podía borrar la palabra con id 1; `strtolower()` de un arreglo daba error 500 | Corregido |
| 5 | Medio | Reportes, Equipos, Censuras | Sin bitácora: no quedaba registro de quién descargó un reporte (lleva nombres y correos) ni de quién cambió equipos o censuras | Corregido |
| 6 | Medio | Celular: Registro, Mi perfil, Consultar estado | El contenido se salía de la pantalla 27–192 px (tablas de osTicket con `size="40"`, `width="800"` y selector de 300 px) | Corregido |
| 7 | Bajo | `include/staff/maits-equipos.inc.php` 127–130, 200–211 (antes) | Consultas N+1: 2 por equipo (miembros y líder) y 1 por miembro (departamento) | Corregido |
| 8 | Bajo | Celular (iPhone) | Campos con letra de 15 px: iOS hace zoom al tocarlos | Corregido |
| 9 | Bajo | `include/maits/censura.php` | Al agregar varias palabras se volvía a leer la lista completa por cada una | Corregido |
| 10 | Bajo | Celular | "Hola, nombre / Mi perfil / Cerrar sesión" se partía en renglones desordenados | Corregido |
| 11 | Info | Reportes PDF | ~9.5 ms por ticket (velocidad de mPDF). 1 500 tickets ≈ 14 s. Límite de 2 000 por grupo ya protege al servidor; para más usar Excel | Sin cambio |
| 12 | Info | `include/.htaccess` | Depende de `AllowOverride` en Apache; confirmar que `/include/` responde 403 | Verificar |

Sin hallazgos en: inyección SQL (todo pasa por `db_input()` o el ORM de osTicket),
XSS (toda salida con `Format::htmlchars`; el JS no usa `innerHTML`), CSRF (todas las
peticiones POST pasan por la revisión global de osTicket), control de acceso (Censuras
solo administradores, Equipos con permiso de rol, Reportes con la visibilidad del
agente), descargas (`attachment`, `no-store`, nombre sin comillas), CSV (protegido
contra fórmulas), Excel (sin caracteres de control), secretos (`ost-config.php` fuera
del repositorio). osTicket 1.18.4 es la versión más reciente e incluye las correcciones
de las vulnerabilidades publicadas en 2026.

## Mediciones (1 524 tickets, 16 agentes, 7 equipos)

| Página | Antes | Después |
|--------|-------|---------|
| Equipos → Mi área | 35 consultas | 26 (ya no crece con los equipos) |
| Equipos → Gestionar | 34 consultas | 21 (ya no crece con los equipos) |
| Reporte Excel / CSV / PDF | 41 consultas, 0.4 s / 0.3 s / 14.5 s | igual (sin N+1) |
| Resto de páginas | < 0.1 s | igual |

## Pruebas

- `php qa/pruebas_maits.php` — 52 pruebas de lógica (censura, opciones del reporte,
  CSV/Excel, equipos) con casos borde y entradas maliciosas.
- `python3 qa/test_seguridad.py` — 24 pruebas contra la página: acceso sin sesión,
  agente sin permisos, CSRF, XSS, datos malformados, IDOR en el portal, bitácora.
- Revisión de dispositivos: 148 páginas en 7 tamaños (360, 390, 768, 1180, 1280, 1366
  y 1920 px) sin desbordes ni errores de JavaScript.
