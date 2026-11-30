<?php
/*********************************************************************
    qa/pruebas_maits.php   [M.A.I.T.S]

    Pruebas automáticas de la lógica propia de M.A.I.T.S (sin navegador):
    censura, opciones del reporte, CSV/Excel y equipos. Incluye casos
    borde y entradas maliciosas.

    Uso (en el servidor o en una copia, NUNCA desde el navegador):
        php qa/pruebas_maits.php
        OST_ROOT=/var/www/html/mesadeayudaITS/pruebas php qa/pruebas_maits.php

    No modifica datos, salvo una palabra de prueba en la lista de
    censuras que se borra al terminar.
**********************************************************************/
if (PHP_SAPI !== 'cli') exit(1);  // solo desde la terminal
chdir((getenv('OST_ROOT') ?: dirname(__DIR__)) . '/scp');
define('APICALL', true); define('API_SESSION', true);
require '../main.inc.php';
require_once INCLUDE_DIR . 'class.maits.php';
require_once INCLUDE_DIR . 'maits/censura.php';
require_once INCLUDE_DIR . 'maits/reporte.php';

$ok = $mal = 0;
function prueba($nombre, $cumple, $detalle = '') {
    global $ok, $mal;
    if ($cumple) { $ok++; echo "  OK    $nombre\n"; }
    else { $mal++; echo "  FALLA $nombre" . ($detalle !== '' ? "  ->  $detalle" : '') . "\n"; }
}

/* ------------------------------------------------------------------ */
echo "\nCensura\n";
$c = function ($t) { return MaitsCensura::texto($t); };
prueba('palabra simple', $c('eres un menso') === 'eres un *****', $c('eres un menso'));
prueba('plural', $c('mensos') === '******');
prueba('mayúsculas y acentos', $c('IMBÉCIL') === '*******', $c('IMBÉCIL'));
prueba('letras repetidas', $c('puuuuto') === '*******');
prueba('números como letras', $c('p3nd3j0') === '*******');
prueba('prefijo con *', $c('pendejada') === '*********');
prueba('no toca palabras normales', $c('computadora mensaje calculo Maricela') === 'computadora mensaje calculo Maricela');
prueba('no toca correos', $c('pedro@saltillo.tecnm.mx') === 'pedro@saltillo.tecnm.mx');
prueba('texto vacío / null', $c('') === '' && $c(null) === null);
prueba('HTML: no rompe etiquetas ni enlaces',
    MaitsCensura::html('<a href="/menso">menso</a> &amp; <b>ok</b>') === '<a href="/menso">*****</a> &amp; <b>ok</b>');
prueba('HTML con <script> se deja igual (lo limpia osTicket al guardar)',
    strpos(MaitsCensura::html('<script>alert(1)</script>'), '<script>') === 0);
prueba('inyección SQL se trata como texto', $c("' OR 1=1 -- menso") === "' OR 1=1 -- *****");
prueba('UTF-8 inválido no truena', is_string(@$c("menso \xC3\x28")) || $c("menso \xC3\x28") === null);
$t0 = microtime(true); $largo = str_repeat('texto normal menso ', 20000); $r = $c($largo);
prueba('texto de 380 KB en menos de 2 s', (microtime(true) - $t0) < 2 && substr_count($r, '*****') === 20000,
    sprintf('%.2f s', microtime(true) - $t0));

echo "\nCensura: validar palabras del administrador\n";
prueba('rechaza vacía', MaitsCensura::validar('') !== null);
prueba('rechaza con espacio', MaitsCensura::validar('mala palabra') !== null);
prueba('rechaza HTML', MaitsCensura::validar('<b>x</b>') !== null);
prueba('rechaza SQL', MaitsCensura::validar("x');DROP TABLE ost_config;--") !== null);
prueba('rechaza * con menos de 3 letras', MaitsCensura::validar('ab*') !== null);
prueba('rechaza muy larga', MaitsCensura::validar(str_repeat('a', 61)) !== null);
prueba('rechaza repetida', MaitsCensura::validar('menso') !== null);
prueba('acepta nueva', MaitsCensura::validar('zzprueba') === null);
prueba('soloIds descarta arreglos y texto', MaitsCensura::soloIds(array('3', 4, array('x'), '1 OR 1', '-2', 'abc')) === array(3, 4));

$errores = array();
$antes = count(MaitsCensura::todas());
$agregadas = MaitsCensura::agregar("zzprueba, zzprueba\nZZPRUEBA; mala palabra", 'pruebas', $errores);
prueba('agregar: sin duplicados aunque cambien mayúsculas', $agregadas === array('zzprueba'), json_encode($agregadas));
prueba('agregar: reporta la inválida', isset($errores['mala palabra']));
prueba('la palabra nueva ya se censura', $c('zzprueba') === '********');
foreach (MaitsCensura::todas() as $p)
    if ($p['palabra'] === 'zzprueba') MaitsCensura::eliminar(array($p['id']));
prueba('eliminar: la lista queda como antes', count(MaitsCensura::todas()) === $antes);
prueba('eliminar con ids inválidos no borra nada', MaitsCensura::eliminar(array(array(1), 'x')) === 0);

/* ------------------------------------------------------------------ */
echo "\nReporte: opciones del formulario\n";
$base = array('formato' => 'xlsx', 'incluir' => array('creados' => '1'), 'periodo' => array('creados' => 'todos'),
    'columnas' => array('number', 'cdata__subject'));
$e = array(); $o = MaitsReporte::leerOpciones($base, $e);
prueba('opciones válidas', !$e && $o['columnas'] === array('number', 'cdata__subject'));
$e = array(); MaitsReporte::leerOpciones(array('formato' => 'xlsx'), $e);
prueba('sin grupos -> error', isset($e['grupos']));
$e = array(); $o = MaitsReporte::leerOpciones(array_merge($base, array('formato' => '../../etc/passwd')), $e);
prueba('formato desconocido -> xlsx', $o['formato'] === 'xlsx');
$e = array(); $o = MaitsReporte::leerOpciones(array_merge($base, array('formato' => array('pdf'))), $e);
prueba('formato como arreglo -> xlsx sin error fatal', $o['formato'] === 'xlsx');
$e = array(); $o = MaitsReporte::leerOpciones(array_merge($base, array('columnas' => array(array('x'), 'number', 'number', 'no_existe; DROP'))), $e);
prueba('columnas: ignora arreglos, repetidas e inexistentes', $o['columnas'] === array('number'), json_encode($o['columnas']));
$rango = function ($d, $h) use ($base) {
    $e = array();
    MaitsReporte::leerOpciones(array_merge($base, array('periodo' => array('creados' => 'rango'),
        'desde' => array('creados' => $d), 'hasta' => array('creados' => $h))), $e);
    return $e;
};
prueba('rango correcto', !$rango('2026-01-01', '2026-06-30'));
prueba('rango invertido -> error', isset($rango('2026-06-30', '2026-01-01')['periodo']));
prueba('31 de febrero -> error', isset($rango('2026-02-31', '2026-03-10')['periodo']));
prueba('fecha con SQL -> error', isset($rango("2026-01-01' OR '1'='1", '2026-03-10')['periodo']));
prueba('fecha como arreglo -> error, no fatal', isset($rango(array('2026-01-01'), '2026-03-10')['periodo']));
prueba('periodo "igual" sin Creados -> error', (function () {
    $e = array();
    MaitsReporte::leerOpciones(array('incluir' => array('cerrados' => 1), 'periodo' => array('cerrados' => 'igual'),
        'columnas' => array('number')), $e);
    return isset($e['periodo']['cerrados']);
})());

echo "\nReporte: CSV y Excel\n";
foreach (array('=HYPERLINK("http://x")', '+cmd|calc', '-2+3', '@SUM(A1)', "\tx") as $v)
    prueba('CSV neutraliza ' . json_encode($v), MaitsReporte::celdaCsv($v)[0] === "'");
prueba('CSV no toca texto normal', MaitsReporte::celdaCsv('Proyector') === 'Proyector');
prueba('Excel quita caracteres de control (archivo no se corrompe)',
    MaitsXlsx::xml("a\x00b\x0Bc<d>&") === 'abc&lt;d&gt;&amp;');

$admin = Staff::objects()->filter(array('isadmin' => 1, 'isactive' => 1))->first();
if ($admin) {
    $GLOBALS['thisstaff'] = $admin;
    $e = array(); $o = MaitsReporte::leerOpciones(array_merge($base, array('formato' => 'csv',
        'periodo' => array('creados' => 'rango'), 'desde' => array('creados' => '2000-01-01'),
        'hasta' => array('creados' => '2000-01-02'))), $e);
    $r = new MaitsReporte($admin, $o);
    prueba('reporte de un periodo sin tickets', $r->contar('creados') === 0 && strlen($r->csv()) > 3);
    $o['formato'] = 'xlsx'; $r = new MaitsReporte($admin, $o); $x = $r->excel();
    prueba('Excel vacío es un .xlsx válido (ZIP)', substr($x, 0, 2) === 'PK');
}

/* ------------------------------------------------------------------ */
echo "\nEquipos\n";
$team = Team::create(); $e = array();
prueba('rechaza agentes inexistentes', !MaitsEquipos::guardar($team, array('nombre' => 'zz equipo', 'miembros' => array(999999)), $e)
    && isset($e['miembros']));
$e = array();
prueba('rechaza nombre vacío o solo HTML', !MaitsEquipos::guardar(Team::create(), array('nombre' => '<b></b>', 'miembros' => array()), $e)
    && isset($e['nombre']));
$equipos = array(); foreach (Team::objects()->order_by('name') as $t) $equipos[] = $t;
$d = MaitsEquipos::detalles($equipos);
$igual = true;
foreach ($equipos as $t) {
    $a = array_map(function ($s) { return $s->getId(); }, $t->getMembers()); sort($a);
    $b = array_map(function ($s) { return $s->getId(); }, $d[$t->getId()]['miembros']); sort($b);
    $lider = $t->getLead();
    $igual = $igual && $a === $b && (($lider ? $lider->getId() : null) === ($d[$t->getId()]['lider'] ? $d[$t->getId()]['lider']->getId() : null));
}
prueba('detalles() da los mismos líderes y miembros que osTicket', $igual);
prueba('detalles() con lista vacía', MaitsEquipos::detalles(array()) === array());

printf("\nResultado: %d correctas, %d fallas\n", $ok, $mal);
exit($mal ? 1 : 0);
