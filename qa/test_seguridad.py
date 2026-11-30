"""Pruebas de seguridad de M.A.I.T.S contra una copia de la página (NO producción).

Uso:  MAITS_URL=http://127.0.0.1:8080 MAITS_DB=maits_local python3 qa/test_seguridad.py
Necesita: un administrador (MAITS_ADMIN / MAITS_ADMIN_PW), un agente sin permisos de
administrador (MAITS_AGENTE / MAITS_AGENTE_PW) y un usuario del portal (MAITS_USUARIO /
MAITS_USUARIO_PW). Crea un ticket y un par de registros de prueba.
"""
import os, re, subprocess, requests
from lib import BASE, tok, staff

DB = os.environ.get('MAITS_DB', 'maits')
ADMIN = (os.environ.get('MAITS_ADMIN', 'maitsadmin'), os.environ.get('MAITS_ADMIN_PW', 'Admin12345!'))
AGENTE = (os.environ.get('MAITS_AGENTE', 'agente1'), os.environ.get('MAITS_AGENTE_PW', 'Admin12345!'))
USUARIO = (os.environ.get('MAITS_USUARIO', 'incidencia@saltillo.tecnm.mx'), os.environ.get('MAITS_USUARIO_PW', 'Prueba12345!'))
XSS = '<script>alert(1)</script><img src=x onerror=alert(2)>'
res = []


def check(nombre, cumple, info=''):
    res.append(bool(cumple))
    print('PASS' if cumple else 'FAIL', nombre, info)


def sql(q):
    return subprocess.run(['mysql', DB, '-N', '-e', q], capture_output=True, text=True).stdout.strip()


def usuario(email, pw):
    s = requests.Session()
    t = tok(s.get(BASE + '/login.php').text)
    s.post(BASE + '/login.php', data={'__CSRFToken__': t, 'luser': email, 'lpasswd': pw})
    r = s.get(BASE + '/tickets.php')
    assert 'Cerrar sesi' in r.text, 'login de usuario fallido'
    s.csrf = tok(r.text)
    return s


adm = staff(*ADMIN)
ag = staff(*AGENTE)

# ---------------- Control de acceso ----------------
anon = requests.Session()
for pag in ('censuras.php', 'reportes.php', 'equipos.php'):
    r = anon.get(BASE + '/scp/' + pag, allow_redirects=False)
    check(f'sin sesión no entra a {pag}', r.status_code in (302, 303) and 'login' in r.headers.get('Location', ''))
r = ag.get(BASE + '/scp/censuras.php')
check('agente sin admin no ve Censuras', 'maits-cens-tabla' not in r.text)
r = ag.post(BASE + '/scp/censuras.php', data={'__CSRFToken__': ag.csrf, 'do': 'agregar', 'palabras': 'zzagente'})
check('agente sin admin no agrega censuras', sql("select count(*) from ost_config where namespace='maits.censura' and `key`='zzagente'") == '0')

# ---------------- CSRF ----------------
r = adm.post(BASE + '/scp/censuras.php', data={'do': 'agregar', 'palabras': 'zzsincsrf'})
check('Censuras sin token CSRF -> rechazado', r.status_code == 400 and
      sql("select count(*) from ost_config where namespace='maits.censura' and `key`='zzsincsrf'") == '0')
r = adm.post(BASE + '/scp/reportes.php', data={'a': 'generar', 'formato': 'csv', 'incluir[creados]': '1', 'columnas[]': 'number'})
check('Reporte sin token CSRF -> rechazado', r.status_code == 400 and 'text/csv' not in r.headers.get('Content-Type', ''))

# ---------------- Censuras: XSS y datos malformados ----------------
r = adm.post(BASE + '/scp/censuras.php', data={'__CSRFToken__': adm.csrf, 'do': 'agregar', 'palabras': XSS})
check('Censuras rechaza HTML como palabra', '<script>alert(1)' not in r.text and
      sql("select count(*) from ost_config where namespace='maits.censura' and value like '%script%'") == '0')
r = adm.post(BASE + '/scp/censuras.php', data={'__CSRFToken__': adm.csrf, 'do': 'probar', 'texto': XSS + ' menso'})
check('Probar: el texto se muestra escapado', '<script>alert(1)' not in r.text and '&lt;script&gt;' in r.text and '*****' in r.text)
r = adm.post(BASE + '/scp/censuras.php', data={'__CSRFToken__': adm.csrf, 'do': 'mass_process', 'a': 'delete', 'ids[][]': '1'})
check('Eliminar con ids malformados no truena ni borra', r.status_code == 200 and 'Marca al menos una palabra' in r.text)
r = adm.post(BASE + '/scp/censuras.php', data={'__CSRFToken__': adm.csrf, 'do': 'agregar', 'palabras[]': 'x', 'a[]': 'y'})
check('Agregar con arreglos no truena', r.status_code == 200)

# ---------------- Reportes: datos malformados y encabezados ----------------
t = tok(adm.get(BASE + '/scp/reportes.php').text)
for nombre, datos in [
    ('columnas como arreglo anidado', {'columnas[0][]': 'number', 'incluir[creados]': '1', 'formato': 'csv'}),
    ('fecha 31 de febrero', {'formato': 'csv', 'incluir[creados]': '1', 'periodo[creados]': 'rango',
                             'desde[creados]': '2026-02-31', 'hasta[creados]': '2026-03-01', 'columnas[]': 'number'}),
    ('fecha con SQL', {'formato': 'csv', 'incluir[creados]': '1', 'periodo[creados]': 'rango',
                       'desde[creados]': "2026-01-01' OR '1'='1", 'hasta[creados]': '2026-03-01', 'columnas[]': 'number'}),
]:
    d = {'__CSRFToken__': t, 'a': 'generar'}; d.update(datos)
    r = adm.post(BASE + '/scp/reportes.php', data=d)
    check(f'Reporte: {nombre} -> sin error 500 ni descarga', r.status_code == 200 and 'attachment' not in r.headers.get('Content-Disposition', ''))
r = adm.post(BASE + '/scp/reportes.php', data={'__CSRFToken__': t, 'a': 'generar', 'formato': 'csv',
                                               'incluir[creados]': '1', 'columnas[]': ['number', 'cdata__subject']})
cd = r.headers.get('Content-Disposition', '')
r2 = adm.post(BASE + '/scp/reportes.php', data={'__CSRFToken__': t, 'a': 'generar', 'formato[]': 'pdf',
                                                'incluir[creados]': '1', 'columnas[]': 'number'})
check('Reporte: formato como arreglo -> usa Excel, sin error 500',
      r2.status_code == 200 and 'spreadsheetml' in r2.headers.get('Content-Type', ''))
check('Reporte: se descarga como adjunto y sin caché', cd.startswith('attachment') and 'no-store' in r.headers.get('Cache-Control', ''))
check('Reporte: queda registrado en la bitácora', sql("select count(*) from ost_syslog where title='M.A.I.T.S: Reporte generado' and created > now() - interval 2 minute") != '0')

# ---------------- Portal: IDOR y XSS en tickets ----------------
cl = usuario(*USUARIO)
ajeno = sql(f"select t.ticket_id from ost_ticket t where t.user_id <> (select user_id from ost_user_email where address='{USUARIO[0]}') limit 1")
r = cl.get(BASE + f'/tickets.php?id={ajeno}')
check('usuario no puede ver tickets de otro (IDOR)', 'thread-body' not in r.text, f'ticket {ajeno}')
r = cl.get(BASE + '/scp/tickets.php', allow_redirects=False)
check('usuario del portal no entra al panel de agentes', r.status_code in (302, 303))

r = cl.get(BASE + '/open.php'); t = tok(r.text)
temas = re.findall(r'<option value="(\d+)"', r.text.split('id="topicId"')[1].split('</select>')[0])
# al mandar solo el tema, osTicket devuelve el formulario con sus campos (nombres aleatorios)
r = cl.post(BASE + '/open.php', data={'__CSRFToken__': t, 'topicId': temas[0], 'a': 'open'})
campos = re.findall(r'<(?:input|textarea)[^>]*name="([0-9a-f]{10,})"', r.text)
d = {'__CSRFToken__': tok(r.text), 'topicId': temas[0], 'a': 'open'}
for c in campos:
    d[c] = 'Prueba XSS ' + XSS + ' menso'
r = cl.post(BASE + '/open.php', data=d)
nuevo = sql("select max(ticket_id) from ost_ticket")
asunto = sql(f"select subject from ost_ticket__cdata where ticket_id={nuevo}")
check('ticket creado con HTML y groserías', 'Prueba XSS' in asunto, asunto[:80])
check('asunto censurado', 'menso' not in asunto and '*****' in asunto)
r = cl.get(BASE + '/tickets.php')
check('lista del usuario: asunto escapado', '<script>alert(1)' not in r.text and '<img src=x' not in r.text)
r = adm.get(BASE + '/scp/tickets.php?queue=1')
check('lista del agente: asunto escapado', '<script>alert(1)' not in r.text and '<img src=x onerror' not in r.text)
r = adm.get(BASE + f'/scp/tickets.php?id={nuevo}')
check('ticket del agente: mensaje sin <script> ejecutable', '<script>alert(1)' not in r.text)

print('RESUMEN', sum(res), '/', len(res))
