<?php
defined('OSTSCPINC') or die('Invalid path');
header("Content-Security-Policy: frame-ancestors ".$cfg->getAllowIframes()."; script-src 'self' 'unsafe-inline'; object-src 'none'");
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" lang="es">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8" />
    <meta http-equiv="refresh" content="7200" />
    <title><?php echo Format::htmlchars($cfg->getTitle() ?: 'M.A.I.T.S'); ?>:: Acceso agentes</title>
    <link rel="stylesheet" href="css/login.css" type="text/css" />
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/font-awesome.min.css?8d38b06"/>
    <!-- [M.A.I.T.S] Tamano adaptable y boton "Regresar" -->
    <link rel="stylesheet" href="css/maits-login.css?v=4" type="text/css" />
    <meta name="robots" content="noindex" />
    <meta http-equiv="cache-control" content="no-cache" />
    <meta http-equiv="pragma" content="no-cache" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="<?php echo ROOT_PATH ?>images/oscar-favicon-32x32.png" sizes="32x32" />
    <link rel="icon" type="image/png" href="<?php echo ROOT_PATH ?>images/oscar-favicon-16x16.png" sizes="16x16" />
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/jquery-3.7.0.min.js?8d38b06"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $("input:not(.dp):visible:enabled:first").focus();
         });
    </script>
</head>
<body id="loginBody">
<?php
// [M.A.I.T.S] Encabezado del Manual de Identidad TecNM 2025 (5.2), igual que el
// portal y el panel: franja blanca con los logotipos y barra azul con el nombre.
$maits_logos = ROOT_PATH.'assets/default/images/institucional/'; ?>
<header class="maits-cabecera">
    <div class="maits-franja">
        <div class="maits-institucional" role="img"
            aria-label="Secretaría de Educación Pública, Tecnológico Nacional de México e Instituto Tecnológico de Saltillo">
            <span class="maits-inst-grupo">
                <img class="maits-inst-sep" src="<?php echo $maits_logos; ?>educacion-sep.png" alt="Educación, Secretaría de Educación Pública">
                <span class="maits-inst-linea" aria-hidden="true"></span>
            </span>
            <span class="maits-inst-grupo">
                <img class="maits-inst-tecnm" src="<?php echo $maits_logos; ?>tecnm.png" alt="Tecnológico Nacional de México">
                <img class="maits-inst-its" src="<?php echo $maits_logos; ?>its-saltillo.png" alt="Instituto Tecnológico de Saltillo">
            </span>
        </div>
    </div>
    <div class="maits-barra">
        <a class="maits-marca" href="<?php echo ROOT_PATH; ?>index.php" title="Ir a la página de usuarios"><span
            class="maits-marca-nombre">M.A.I.T.S</span><span class="maits-marca-sub">Acceso agentes</span></a>
    </div>
</header>

