<?php
/*********************************************************************
    class.maits.php   [M.A.I.T.S]

    Funciones propias de M.A.I.T.S para el panel de agentes:
      - Permiso de rol "Crear y editar equipos" (Administración ->
        Agentes -> Roles -> pestaña "M.A.I.T.S").
      - Datos para la pestaña "Equipos" (mi área / gestionar equipos).

    Se carga desde scp/staff.inc.php.
**********************************************************************/

class MaitsEquipos {

    const PERM_GESTIONAR = 'maits.equipos.gestionar';

    static protected $perms = array(
        self::PERM_GESTIONAR => array(
            'title' => 'Crear y editar equipos',
            'desc'  => 'Permite crear equipos, elegir a su líder y a sus miembros desde el panel de agentes (pestaña "Equipos"), sin entrar a Administración.',
        ),
    );

    static function getPermissions() {
        return self::$perms;
    }

    /** ¿El agente puede crear/editar equipos? (administradores siempre) */
    static function puedeGestionar($staff) {
        if (!$staff instanceof Staff)
            return false;
        // false = revisar el rol del departamento principal y de los
        // departamentos con acceso extendido
        return $staff->isAdmin()
            || $staff->hasPerm(self::PERM_GESTIONAR, false);
    }

    /** Departamentos del agente: principal + acceso extendido, con su rol */
    static function departamentosDe(Staff $staff) {
        $lista = array();
        if (($d = $staff->getDept()))
            $lista[$d->getId()] = array(
                'dept' => $d,
                'tipo' => 'Principal',
                'rol'  => $staff->getRole() ? $staff->getRole()->getName() : '',
            );
        foreach (StaffDeptAccess::objects()
                ->filter(array('staff_id' => $staff->getId()))
                ->select_related('dept', 'role') as $da) {
            if (!$da->dept || isset($lista[$da->dept_id]))
                continue;
            $lista[$da->dept_id] = array(
                'dept' => $da->dept,
                'tipo' => 'Acceso extendido',
                'rol'  => $da->role ? $da->role->getName() : '',
            );
        }
        return $lista;
    }

    /** Miembros de un departamento: [staff, tipo, rol] */
    static function miembrosDe(Dept $dept) {
        $lista = array();
        foreach (Staff::objects()
                ->filter(array('dept_id' => $dept->getId(), 'isactive' => 1))
                ->select_related('role')
                ->order_by('firstname', 'lastname') as $s) {
            $lista[$s->getId()] = array($s, 'Principal', $s->role ? $s->role->getName() : '');
        }
        foreach (StaffDeptAccess::objects()
                ->filter(array('dept_id' => $dept->getId(), 'staff__isactive' => 1))
                ->select_related('staff', 'role') as $da) {
            if (!$da->staff || isset($lista[$da->staff_id]))
                continue;
            $lista[$da->staff_id] = array($da->staff, 'Acceso extendido',
                $da->role ? $da->role->getName() : '');
        }
        return $lista;
    }

    /** Equipos donde el agente es miembro o líder */
    static function equiposDe(Staff $staff) {
        return Team::objects()
            ->filter(Q::any(array(
                'members__staff_id' => $staff->getId(),
                'lead_id' => $staff->getId(),
            )))
            ->distinct('team_id')
            ->order_by('name');
    }

    /**
     * Líder y miembros de varios equipos con 2 consultas en total.
     * Antes cada equipo hacía su propia consulta de miembros, otra de líder
     * y otra por el departamento de cada miembro (N+1).
     * Devuelve [team_id => ['lider' => Staff|null, 'miembros' => Staff[]]].
     */
    static function detalles($equipos) {
        $res = array();
        $lideres = array();
        foreach ($equipos as $t) {
            $res[$t->getId()] = array('lider' => null, 'miembros' => array());
            if ($t->lead_id)
                $lideres[$t->getId()] = (int) $t->lead_id;
        }
        if (!$res)
            return $res;

        $agentes = array();
        foreach (TeamMember::objects()
                ->filter(array('team_id__in' => array_keys($res)))
                ->select_related('staff', 'staff__dept')
                ->order_by('staff__firstname', 'staff__lastname') as $m) {
            if (!$m->staff)
                continue;
            $res[$m->team_id]['miembros'][] = $m->staff;
            $agentes[$m->staff_id] = $m->staff;
        }
        // líderes que no son miembros (normalmente ya vienen en la consulta anterior)
        if ($faltan = array_diff(array_unique($lideres), array_keys($agentes)))
            foreach (Staff::objects()->filter(array('staff_id__in' => $faltan)) as $s)
                $agentes[$s->getId()] = $s;
        foreach ($lideres as $tid => $sid)
            $res[$tid]['lider'] = $agentes[$sid] ?? null;
        return $res;
    }

    /** Agentes activos para elegir líder/miembros */
    static function agentesActivos() {
        return Staff::objects()
            ->filter(array('isactive' => 1))
            ->select_related('dept')
            ->order_by('dept__name', 'firstname', 'lastname');
    }

    /**
     * Crear o actualizar un equipo con los datos del formulario.
     * El líder se agrega automáticamente como miembro.
     */
    static function guardar(Team $team, $vars, &$errors) {
        $miembros = array_values(array_unique(array_filter(array_map('intval',
            (array) ($vars['miembros'] ?? array())))));
        $lider = (int) ($vars['lider'] ?? 0);
        if ($lider && !in_array($lider, $miembros))
            $miembros[] = $lider;

        // Solo agentes activos (el formulario solo muestra esos, pero un POST
        // armado a mano podía guardar un líder inexistente: Team::update()
        // guarda el equipo ANTES de revisar a los miembros)
        $activos = array();
        if ($miembros)
            foreach (Staff::objects()
                    ->filter(array('staff_id__in' => $miembros, 'isactive' => 1))
                    ->values_flat('staff_id') as $fila)
                $activos[] = (int) $fila[0];
        if (array_diff($miembros, $activos))
            $errors['miembros'] = 'Uno o más agentes elegidos no existen o están inactivos.';

        // Conservar los avisos que un administrador haya configurado; los
        // miembros nuevos reciben avisos del equipo
        $alertas = array();
        $previos = array();
        if ($team->getId())
            foreach ($team->members as $m)
                $previos[$m->staff_id] = $m->isAlertsEnabled() ? 1 : 0;
        foreach ($miembros as $id)
            $alertas[$id] = $previos[$id] ?? 1;

        $datos = array(
            'id'        => $team->getId() ?: 0,
            // sin etiquetas HTML: Team::update() las quita al guardar, así
            // que hay que quitarlas antes para que "ya existe" funcione
            'name'      => trim(Format::striptags($vars['nombre'] ?? '')),
            'lead_id'   => $lider,
            'isenabled' => !empty($vars['activo']) ? 1 : 0,
            'notes'     => $vars['notas'] ?? '',
            'members'   => $miembros,
            'member_alerts' => $alertas,
        );
        // Team::update() apaga "sin avisos" si no viene la llave
        if ($team->getId() && ($team->flags & Team::FLAG_NOALERTS))
            $datos['noalerts'] = 1;
        if (!$datos['name'])
            $errors['nombre'] = 'Escribe el nombre del equipo.';
        if (!$miembros)
            $errors['miembros'] = 'Elige al menos un miembro (o un líder).';
        if ($errors)
            return false;

        $nuevo = !$team->getId();
        $ok = $team->update($datos, $errors);
        if (isset($errors['name']))
            $errors['nombre'] = ($errors['name'] == __('Team name already exists'))
                ? 'Ya existe un equipo con ese nombre.' : $errors['name'];
        if ($ok)
            MaitsBitacora::registrar($nuevo ? 'Equipo creado' : 'Equipo modificado',
                sprintf('Equipo "%s" (id %d): líder %d, miembros %s.', $datos['name'],
                    $team->getId(), $lider, implode(', ', $miembros)));
        return $ok;
    }
}

/**
 * Bitácora de acciones de M.A.I.T.S en Administración → Panel de control →
 * Registros del sistema (quién creó un reporte, cambió un equipo o la lista
 * de censuras). Se guarda aunque el nivel de registro sea "Error", porque
 * son pocas acciones y sirven para auditoría (los reportes llevan datos
 * personales: nombres y correos).
 */
class MaitsBitacora {
    static function registrar($titulo, $detalle) {
        global $ost, $thisstaff;
        if (!$ost)
            return false;
        $quien = ($thisstaff instanceof Staff)
            ? sprintf('%s (%s)', $thisstaff->getName(), $thisstaff->getUserName()) : 'sistema';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return $ost->log(LOG_INFO, 'M.A.I.T.S: ' . $titulo,
            sprintf('%s Hecho por %s desde %s.', $detalle, $quien, $ip), false, true);
    }
}

RolePermission::register('M.A.I.T.S', MaitsEquipos::getPermissions());
