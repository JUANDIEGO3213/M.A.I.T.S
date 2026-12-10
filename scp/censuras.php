<?php
/*********************************************************************
    censuras.php   [M.A.I.T.S]

    Panel de administración → Administrar → Censuras.
    Lista de palabras ofensivas que se cambian por asteriscos en los
    tickets y mensajes. Solo para administradores.
**********************************************************************/
require('admin.inc.php');
require_once(INCLUDE_DIR.'maits/censura.php');

$errors = array();
$accion = is_string($_REQUEST['a'] ?? null) ? $_REQUEST['a'] : '';
$palabra = null;
$prueba = null;

if (!empty($_REQUEST['id']) && !($palabra = MaitsCensura::buscar((int) $_REQUEST['id']))) {
    $errors['err'] = 'Esa palabra ya no existe (tal vez alguien la eliminó).';
}

if ($_POST) {
    switch ($_POST['do'] ?? '') {
    case 'agregar':
        $errores = array();
        $agregadas = MaitsCensura::agregar(is_scalar($_POST['palabras'] ?? null) ? (string) $_POST['palabras'] : '',
            (string) $thisstaff->getName(), $errores);
        $texto = '';
        if ($agregadas)
            MaitsBitacora::registrar('Censuras agregadas', 'Palabras: ' . implode(', ', $agregadas) . '.');
        if ($agregadas) {
            $texto = (count($agregadas) == 1)
                ? sprintf('Se agregó la censura "%s".', Format::htmlchars($agregadas[0]))
                : sprintf('Se agregaron %d censuras: %s.', count($agregadas),
                    Format::htmlchars(implode(', ', $agregadas)));
        }
        if ($errores) {
            $lineas = array();
            foreach ($errores as $p => $e)
                $lineas[] = ($p !== '' ? '<strong>'.Format::htmlchars($p).'</strong>: ' : '').Format::htmlchars($e);
            if (!$agregadas) {
                $errors['err'] = 'No se agregó ninguna palabra:<br>'.implode('<br>', $lineas);
                $accion = 'agregar';
                break;
            }
            $_SESSION['::sysmsgs']['warn'] = $texto.'<br>Estas no se agregaron:<br>'.implode('<br>', $lineas);
        } else {
            $_SESSION['::sysmsgs']['msg'] = $texto;
        }
        Http::redirect('censuras.php');
        break;

    case 'editar':
        $error = null;
        $nueva = is_scalar($_POST['palabra'] ?? null) ? (string) $_POST['palabra'] : '';
        if ($palabra && MaitsCensura::editar($palabra['id'], $nueva, $error)) {
            MaitsBitacora::registrar('Censura editada', sprintf('"%s" ahora es "%s".', $palabra['palabra'], trim($nueva)));
            $_SESSION['::sysmsgs']['msg'] = sprintf('Se guardó la censura "%s".',
                Format::htmlchars(trim($nueva)));
            Http::redirect('censuras.php');
        }
        $errors['palabra'] = $error;
        $errors['err'] = 'No se guardó el cambio. Revisa lo marcado en rojo.';
        break;

    case 'mass_process':
        $ids = MaitsCensura::soloIds($_POST['ids'] ?? array());
        if (!$ids) {
            $errors['err'] = 'Marca al menos una palabra para eliminarla.';
        } elseif (($_POST['a'] ?? '') === 'delete') {
            $nombres = array();
            foreach (MaitsCensura::todas() as $p)
                if (in_array($p['id'], $ids, true))
                    $nombres[] = $p['palabra'];
            $n = MaitsCensura::eliminar($ids);
            if ($n)
                MaitsBitacora::registrar('Censuras eliminadas', 'Palabras: ' . implode(', ', $nombres) . '.');
            $_SESSION['::sysmsgs']['msg'] = ($n == 1)
                ? 'Se eliminó 1 censura.' : sprintf('Se eliminaron %d censuras.', $n);
            Http::redirect('censuras.php');
        }
        break;

    case 'probar':
        $t = is_scalar($_POST['texto'] ?? null) ? mb_substr((string) $_POST['texto'], 0, 5000) : '';
        $prueba = array('original' => $t, 'resultado' => MaitsCensura::texto($t));
        break;
    }
}

$nav->setTabActive('manage');
$ost->setPageTitle('Censuras');
require(STAFFINC_DIR.'header.inc.php');
require(STAFFINC_DIR.'maits-censuras.inc.php');
include(STAFFINC_DIR.'footer.inc.php');
