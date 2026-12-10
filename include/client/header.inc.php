<?php
$title=($cfg && is_object($cfg) && $cfg->getTitle())
    ? $cfg->getTitle() : 'osTicket :: '.__('Support Ticket System');
$signin_url = ROOT_PATH . "login.php"
    . ($thisclient ? "?e=".urlencode($thisclient->getEmail()) : "");
$signout_url = ROOT_PATH . "logout.php?auth=".$ost->getLinkToken();

header("Content-Type: text/html; charset=UTF-8");
header("Content-Security-Policy: frame-ancestors ".$cfg->getAllowIframes()."; script-src 'self' 'unsafe-inline'; object-src 'none'");

if (($lang = Internationalization::getCurrentLanguage())) {
    $langs = array_unique(array($lang, $cfg->getPrimaryLanguage()));
    $langs = Internationalization::rfc1766($langs);
    header("Content-Language: ".implode(', ', $langs));
}
?>
<!DOCTYPE html>
<html<?php
if ($lang
        && ($info = Internationalization::getLanguageInfo($lang))
        && (@$info['direction'] == 'rtl'))
    echo ' dir="rtl" class="rtl"';
if ($lang) {
    echo ' lang="' . $lang . '"';
}

// Dropped IE Support Warning
if (osTicket::is_ie())
    $ost->setWarning(__('osTicket no longer supports Internet Explorer.'));
?>>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <title><?php echo Format::htmlchars($title); ?></title>
    <meta name="description" content="customer support platform">
    <meta name="keywords" content="osTicket, Customer support system, support ticket system">
    <meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/osticket.css?8d38b06" media="screen"/>
    <link rel="stylesheet" href="<?php echo ASSETS_PATH; ?>css/theme.css?8d38b06-maits2" media="screen"/>
    <link rel="stylesheet" href="<?php echo ASSETS_PATH; ?>css/print.css?8d38b06" media="print"/>
    <link rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/typeahead.css?8d38b06"
         media="screen" />
    <link type="text/css" href="<?php echo ROOT_PATH; ?>css/ui-lightness/jquery-ui-1.13.2.custom.min.css?8d38b06"
        rel="stylesheet" media="screen" />
    <link rel="stylesheet" href="<?php echo ROOT_PATH ?>css/jquery-ui-timepicker-addon.css?8d38b06" media="all"/>
    <link rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/thread.css?8d38b06" media="screen"/>
    <link rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/redactor.css?8d38b06" media="screen"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/font-awesome.min.css?8d38b06"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/flags.css?8d38b06"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/rtl.css?8d38b06"/>
    <link type="text/css" rel="stylesheet" href="<?php echo ROOT_PATH; ?>css/select2.min.css?8d38b06"/>
    <!-- Estilos de M.A.I.T.S (van al final para tener prioridad) -->
    <link rel="stylesheet" href="<?php echo ASSETS_PATH; ?>css/maits.css?v=5" media="screen"/>
    <!-- Favicons -->
    <link rel="icon" type="image/png" href="<?php echo ROOT_PATH ?>images/oscar-favicon-32x32.png" sizes="64x64" />
    <link rel="icon" type="image/png" href="<?php echo ROOT_PATH ?>images/oscar-favicon-16x16.png" sizes="16x16" />
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/jquery-3.7.0.min.js?8d38b06"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/jquery-ui-1.13.2.custom.min.js?8d38b06"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/jquery-ui-timepicker-addon.js?8d38b06"></script>
    <script src="<?php echo ROOT_PATH; ?>js/osticket.js?8d38b06"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/filedrop.field.js?8d38b06"></script>
    <script src="<?php echo ROOT_PATH; ?>js/bootstrap-typeahead.js?8d38b06"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/redactor.min.js?8d38b06"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/redactor-plugins.js?8d38b06"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/redactor-osticket.js?8d38b06m1"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/maits-imagenes.js?v=1"></script>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>js/select2.min.js?8d38b06"></script>
    <?php
    if($ost && ($headers=$ost->getExtraHeaders())) {
        echo "\n\t".implode("\n\t", $headers)."\n";
    }

    // Offer alternate links for search engines
    // @see https://support.google.com/webmasters/answer/189077?hl=en
    if (($all_langs = Internationalization::getConfiguredSystemLanguages())
        && (count($all_langs) > 1)
    ) {
        $langs = Internationalization::rfc1766(array_keys($all_langs));
        $qs = array();
        parse_str($_SERVER['QUERY_STRING'], $qs);
        foreach ($langs as $L) {
            $qs['lang'] = $L; ?>
        <link rel="alternate" href="//<?php echo $_SERVER['HTTP_HOST'] . htmlspecialchars($_SERVER['REQUEST_URI']); ?>?<?php
            echo http_build_query($qs); ?>" hreflang="<?php echo $L; ?>" />
<?php
        } ?>
        <link rel="alternate" href="//<?php echo $_SERVER['HTTP_HOST'] . htmlspecialchars($_SERVER['REQUEST_URI']); ?>"
            hreflang="x-default" />
<?php
    }
    ?>
</head>
<body>
    <div id="container">
        <?php
        if($ost->getError())
            echo sprintf('<div class="error_bar">%s</div>', $ost->getError());
        elseif($ost->getWarning())
            echo sprintf('<div class="warning_bar">%s</div>', $ost->getWarning());
        elseif($ost->getNotice())
            echo sprintf('<div class="notice_bar">%s</div>', $ost->getNotice());
        ?>
        <?php
        // [M.A.I.T.S] Encabezado segun el Manual de Identidad TecNM 2025 (5.2):
        // franja blanca con los logotipos a la izquierda y la cuenta a la derecha;
        // debajo, la barra azul institucional con el nombre del sistema y el menu.
        // (Sin el cintillo de Gobierno de Mexico: el sitio no es de gobierno.) ?>
        <div id="header">
            <?php
            // [M.A.I.T.S] Convivencia de logotipos (Manual de Identidad TecNM 2025,
            // 1.4 "Instituto Tecnologico Federal o Centro" y 3.1 Proporcion):
            // Educacion (SEP) | linea dorada | TecNM  ITS Saltillo (al 80%)
            $maits_logos = ASSETS_PATH.'images/institucional/'; ?>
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
            <div class="maits-cuenta<?php
                if ($thisclient && is_object($thisclient) && $thisclient->isValid()
                    && !$thisclient->isGuest()) echo ' maits-con-sesion'; ?>">
             <?php
                // [M.A.I.T.S] Zona de la cuenta: nombre del usuario y botones claros
                if ($thisclient && is_object($thisclient) && $thisclient->isValid()
                    && !$thisclient->isGuest()) { ?>
                <span class="maits-hola">Hola, <strong><?php echo Format::htmlchars($thisclient->getName()); ?></strong></span>
                <a href="<?php echo ROOT_PATH; ?>profile.php"><i class="icon-user"></i> Mi perfil</a>
                <a href="<?php echo $signout_url; ?>"><i class="icon-signout"></i> Cerrar sesión</a>
            <?php
            } elseif($nav) {
                if ($thisclient && $thisclient->isValid() && $thisclient->isGuest()) { ?>
                    <a href="<?php echo $signout_url; ?>"><i class="icon-signout"></i> Cerrar sesión</a><?php
                }
                elseif ($cfg->getClientRegistrationMode() != 'disabled') { ?>
                    <a class="maits-entrar" href="<?php echo $signin_url; ?>"><i class="icon-signin"></i> Iniciar sesión</a>
<?php
                }
            } ?>
<?php
if (($all_langs = Internationalization::getConfiguredSystemLanguages())
    && (count($all_langs) > 1)
) {
    $qs = array();
    parse_str($_SERVER['QUERY_STRING'], $qs);
    foreach ($all_langs as $code=>$info) {
        list($lang, $locale) = explode('_', $code);
        $qs['lang'] = $code;
?>
        <a class="flag flag-<?php echo strtolower($info['flag'] ?: $locale ?: $lang); ?>"
            href="?<?php echo http_build_query($qs);
            ?>" title="<?php echo Internationalization::getLanguageDescription($code); ?>">&nbsp;</a>
<?php }
} ?>
            </div>
        </div>
        <div class="clear"></div>
        <?php
        if($nav){ ?>
        <ul id="nav" class="flush-left">
            <li class="maits-marca"><a href="<?php echo ROOT_PATH; ?>index.php" title="Ir al inicio"
                aria-label="M.A.I.T.S, ir al inicio"><span class="maits-marca-nombre">M.A.I.T.S</span><span
                class="maits-marca-sub">Soporte &middot; Tickets</span></a></li>
            <?php
            // [M.A.I.T.S] Nombres e iconos del menu mas faciles de entender
            $maits_menu = array(
                'home'    => array('icon-home',   'Inicio'),
                'new'     => array('icon-plus',   'Crear un ticket'),
                'tickets' => array('icon-list',   'Mis tickets'),
                'kb'      => array('icon-book',   null),
            );
            if($nav && ($navs=$nav->getNavLinks()) && is_array($navs)){
                foreach($navs as $name =>$nav) {
                    if($name == 'status') continue; // oculta la opcion "Ver Estado de un Ticket" de la pagina inical
                    $icono = isset($maits_menu[$name]) ? $maits_menu[$name][0] : 'icon-circle-blank';
                    $texto = (isset($maits_menu[$name]) && $maits_menu[$name][1])
                        ? $maits_menu[$name][1] : strip_tags($nav['desc']);
                    if ($name == 'tickets' && $thisclient && $thisclient->isValid())
                        $texto .= sprintf(' <span class="maits-contador" title="Tickets en total">%d</span>',
                            $thisclient->getNumTickets());
                    echo sprintf('<li><a class="%s %s" href="%s"%s><i class="%s"></i> %s</a></li>%s',
                        $nav['active']?'active':'', $name, (ROOT_PATH.$nav['href']),
                        $nav['active']?' aria-current="page"':'', $icono, $texto, "\n");
                }
            } ?>
            <?php
                 $clienteLogueado = $thisclient && $thisclient->isValid();
                 $esAgente = $clienteLogueado && Staff::getIdByEmail($thisclient->getEmail());
                 if (!$clienteLogueado || $esAgente) { ?>
                     <li class="maits-nav-agentes"><a class="agent" href="<?php echo ROOT_PATH; ?>scp/login.php" title="Solo para el personal que atiende los tickets"><i class="icon-briefcase"></i> Acceso agentes</a></li>
               <?php }?>
        </ul>
        <?php
        }else{ ?>
         <hr>
        <?php
        } ?>
        <div id="content">

         <?php if($errors['err']) { ?>
            <div id="msg_error"><?php echo $errors['err']; ?></div>
         <?php }elseif($msg) { ?>
            <div id="msg_notice"><?php echo $msg; ?></div>
         <?php }elseif($warn) { ?>
            <div id="msg_warning"><?php echo $warn; ?></div>
         <?php } ?>
