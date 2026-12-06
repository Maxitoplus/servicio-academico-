<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class ControlEscolarController extends Controller
{
    private const ROLES = ['administrador','secretaria','cajero','docente','tutor','alumno','direccion','rh'];

    private function opciones(): array
    {
        return [
            'alumnos' => DB::table('alumnos')->where('estatus','Activo')->orderBy('matricula')->get()->mapWithKeys(fn($a) => [$a->id => "$a->matricula - $a->nombres $a->apellido_paterno"])->all(),
            'tutores' => DB::table('tutores')->orderBy('nombres')->get()->mapWithKeys(fn($t) => [$t->id => "$t->nombres $t->apellido_paterno"])->all(),
            'cuentasTutor' => DB::table('users')->where('rol','tutor')->where('activo',true)->whereNotIn('id', DB::table('tutores')->whereNotNull('user_id')->select('user_id'))->orderBy('email')->pluck('email','id')->all(),
            'grupos' => DB::table('grupos as g')->join('ciclos_escolares as c','c.id','=','g.ciclo_escolar_id')->where('c.activo',true)->select('g.id','g.grado','g.nombre_grupo','c.nombre as ciclo')->orderBy('g.grado')->get()->mapWithKeys(fn($g) => [$g->id => "$g->grado$g->nombre_grupo - $g->ciclo"])->all(),
            'docentes' => DB::table('docentes')->where('estatus','Activo')->orderBy('nombres')->get()->mapWithKeys(fn($d) => [$d->id => "$d->numero_empleado - $d->nombres $d->apellidos"])->all(),
            'materias' => DB::table('materias')->where('activa',true)->orderBy('nombre')->pluck('nombre','id')->all(),
        ];
    }

    public function index(Request $request)
    {
        $modo = $request->route('modo');
        $o = $this->opciones();
        $texto = fn($label,$max=100,$required=true,$type='text') => ['label'=>$label,'type'=>$type,'max'=>$max,'required'=>$required];
        $select = fn($label,$options,$required=true) => ['label'=>$label,'type'=>'select','options'=>$options,'required'=>$required];
        [$titulo,$campos,$query,$columnas] = match($modo) {
            'usuarios' => ['Usuarios', [
                'name'=>$texto('Nombre',255), 'email'=>$texto('Correo',255,true,'email'),
                'password'=>$texto('Contraseña (mínimo 12 caracteres)',128,true,'password'),
                'password_confirmation'=>$texto('Confirmar contraseña',128,true,'password'),
                'rol'=>$select('Rol',array_combine(self::ROLES,self::ROLES)),
            ], DB::table('users')->select('id','name','email','rol','activo'), ['name'=>'Nombre','email'=>'Correo','rol'=>'Rol','activo'=>'Activo']],
            'tutores' => ['Tutores', [
                'nombres'=>$texto('Nombres'), 'apellido_paterno'=>$texto('Apellido paterno',60), 'apellido_materno'=>$texto('Apellido materno',60,false),
                'telefono'=>$texto('Teléfono',20,false), 'email'=>$texto('Correo de contacto',150,false,'email'), 'user_id'=>$select('Cuenta de acceso (opcional)',$o['cuentasTutor'],false),
            ], DB::table('tutores as t')->leftJoin('users as u','u.id','=','t.user_id')->select('t.id','t.nombres','t.apellido_paterno','t.apellido_materno','t.telefono','t.email','u.email as cuenta'), ['nombres'=>'Nombres','apellido_paterno'=>'Apellido paterno','apellido_materno'=>'Apellido materno','telefono'=>'Teléfono','email'=>'Correo','cuenta'=>'Cuenta vinculada']],
            'vinculos' => ['Vincular alumnos y tutores', [
                'alumno_id'=>$select('Alumno',$o['alumnos']), 'tutor_id'=>$select('Tutor',$o['tutores']), 'parentesco'=>$select('Parentesco',['Padre'=>'Padre','Madre'=>'Madre','Tutor legal'=>'Tutor legal','Otro'=>'Otro']), 'es_principal'=>$select('Contacto principal',[0=>'No',1=>'Sí']),
            ], DB::table('alumno_tutor as v')->join('alumnos as a','a.id','=','v.alumno_id')->join('tutores as t','t.id','=','v.tutor_id')->select('v.id','a.matricula','a.nombres as alumno','t.nombres as tutor','t.apellido_paterno','v.parentesco','v.es_principal'), ['matricula'=>'Matrícula','alumno'=>'Alumno','tutor'=>'Tutor','apellido_paterno'=>'Apellido del tutor','parentesco'=>'Parentesco','es_principal'=>'Principal']],
            'inscripciones' => ['Inscripciones', [
                'alumno_id'=>$select('Alumno',$o['alumnos']), 'grupo_id'=>$select('Grupo del ciclo activo',$o['grupos']), 'fecha_inscripcion'=>$texto('Fecha de inscripción',10,true,'date'),
            ], DB::table('inscripciones as i')->join('alumnos as a','a.id','=','i.alumno_id')->join('grupos as g','g.id','=','i.grupo_id')->join('ciclos_escolares as c','c.id','=','g.ciclo_escolar_id')->select('i.id','a.matricula','a.nombres','a.apellido_paterno','g.grado','g.nombre_grupo','c.nombre as ciclo','i.fecha_inscripcion','i.estatus'), ['matricula'=>'Matrícula','nombres'=>'Alumno','apellido_paterno'=>'Apellido','grado'=>'Grado','nombre_grupo'=>'Grupo','ciclo'=>'Ciclo','fecha_inscripcion'=>'Fecha','estatus'=>'Estado']],
            'asignaciones-docentes' => ['Docentes por grupo', [
                'grupo_id'=>$select('Grupo',$o['grupos']), 'docente_id'=>$select('Docente',$o['docentes']), 'tipo_asignacion'=>$select('Tipo',['Titular'=>'Titular','Auxiliar'=>'Auxiliar']),
            ], DB::table('grupo_docente as x')->join('grupos as g','g.id','=','x.grupo_id')->join('ciclos_escolares as c','c.id','=','g.ciclo_escolar_id')->join('docentes as d','d.id','=','x.docente_id')->select('x.id','g.grado','g.nombre_grupo','c.nombre as ciclo','d.nombres','d.apellidos','x.tipo_asignacion'), ['grado'=>'Grado','nombre_grupo'=>'Grupo','ciclo'=>'Ciclo','nombres'=>'Docente','apellidos'=>'Apellidos','tipo_asignacion'=>'Asignación']],
            'asignaciones-materias' => ['Materias por grupo', [
                'grupo_id'=>$select('Grupo',$o['grupos']), 'materia_id'=>$select('Materia',$o['materias']), 'docente_id'=>$select('Docente',$o['docentes']),
            ], DB::table('grupo_materias as x')->join('grupos as g','g.id','=','x.grupo_id')->join('ciclos_escolares as c','c.id','=','g.ciclo_escolar_id')->join('materias as m','m.id','=','x.materia_id')->leftJoin('docentes as d','d.id','=','x.docente_id')->select('x.id','g.grado','g.nombre_grupo','c.nombre as ciclo','m.nombre as materia','d.nombres','d.apellidos'), ['grado'=>'Grado','nombre_grupo'=>'Grupo','ciclo'=>'Ciclo','materia'=>'Materia','nombres'=>'Docente','apellidos'=>'Apellidos']],
            default => abort(404),
        };
        if ($modo === 'usuarios') {
            $f = $request->validate(['buscar'=>'nullable|string|max:120','rol'=>'nullable|in:'.implode(',',self::ROLES),'activo'=>'nullable|in:0,1']);
            if (!empty($f['buscar'])) $query->where(fn($q)=>$q->where('name','like','%'.$f['buscar'].'%')->orWhere('email','like','%'.$f['buscar'].'%'));
            if (!empty($f['rol'])) $query->where('rol',$f['rol']);
            if (isset($f['activo'])) $query->where('activo',(int)$f['activo']);
        }
        // Nunca se consultan contraseñas ni secretos 2FA para la vista.
        $columnaOrden = match ($modo) {
            'usuarios' => 'users.id',
            'tutores' => 't.id',
            'vinculos' => 'v.id',
            'inscripciones' => 'i.id',
            'asignaciones-docentes' => 'x.id',
            'asignaciones-materias' => 'x.id',
            default => abort(404),
        };

        $registros = $query
            ->orderByDesc($columnaOrden)
            ->paginate(15)
            ->withQueryString();
        return response()->view('control-escolar.index', compact('modo','titulo','campos','registros','columnas','o'))->header('Cache-Control','private, no-store');
    }

    private function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo=>$mensaje]);
    }

    private function grupoActivo(int $id): object
    {
        $g = DB::table('grupos')->where('id',$id)->lockForUpdate()->first();
        if (!$g || !DB::table('ciclos_escolares')->where('id',$g->ciclo_escolar_id)->where('activo',true)->exists()) {
            $this->error('grupo_id','Selecciona un grupo de un ciclo activo.');
        }
        return $g;
    }

    public function store(Request $request)
    {
        $modo = $request->route('modo');
        $reglas = match($modo) {
            'usuarios'=>['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>['required','string','min:12','max:128','confirmed','regex:/[a-z]/','regex:/[A-Z]/','regex:/[0-9]/','regex:/[^a-zA-Z0-9]/'],'rol'=>['required',Rule::in(self::ROLES)]],
            'tutores'=>['nombres'=>'required|string|max:100','apellido_paterno'=>'required|string|max:60','apellido_materno'=>'nullable|string|max:60','telefono'=>'nullable|digits:10','email'=>'nullable|email|max:150','user_id'=>['nullable','integer',Rule::exists('users','id')->where('rol','tutor')->where('activo',true),'unique:tutores,user_id']],
            'vinculos'=>['alumno_id'=>'required|integer|exists:alumnos,id','tutor_id'=>'required|integer|exists:tutores,id','parentesco'=>'required|in:Padre,Madre,Tutor legal,Otro','es_principal'=>'required|boolean'],
            'inscripciones'=>['alumno_id'=>'required|integer|exists:alumnos,id','grupo_id'=>'required|integer|exists:grupos,id','fecha_inscripcion'=>'required|date_format:Y-m-d|before_or_equal:today'],
            'asignaciones-docentes'=>['grupo_id'=>'required|integer|exists:grupos,id','docente_id'=>'required|integer|exists:docentes,id','tipo_asignacion'=>'required|in:Titular,Auxiliar'],
            'asignaciones-materias'=>['grupo_id'=>'required|integer|exists:grupos,id','materia_id'=>'required|integer|exists:materias,id','docente_id'=>'required|integer|exists:docentes,id'],
            default=>abort(404),
        };
        $d = $request->validate($reglas);
        try {
            DB::transaction(function() use($modo,$d) {
                $ts = ['created_at'=>now(),'updated_at'=>now()];
                if ($modo==='usuarios') {
                    $u = new User();
                    $u->forceFill(['name'=>$d['name'],'email'=>$d['email'],'password'=>Hash::make($d['password']),'rol'=>$d['rol'],'activo'=>true])->save();
                    \App\Services\Bitacora::registrar('usuario.creado','users',$u->id,['rol'=>$u->rol]);
                    return;
                }
                if ($modo==='tutores') {
                    $tutorId=DB::table('tutores')->insertGetId($d+$ts); \App\Services\Bitacora::registrar('tutor.creado','tutores',$tutorId);
                    return;
                }
                if (in_array($modo,['vinculos','inscripciones'],true)) {
                    $a = DB::table('alumnos')->where('id',$d['alumno_id'])->lockForUpdate()->first();
                    if (!$a || $a->estatus!=='Activo') $this->error('alumno_id','El alumno debe estar activo.');
                }
                if ($modo==='vinculos') {
                    if (DB::table('alumno_tutor')->where('alumno_id',$d['alumno_id'])->where('tutor_id',$d['tutor_id'])->exists()) $this->error('tutor_id','La relación ya existe.');
                    if ($d['es_principal']) DB::table('alumno_tutor')->where('alumno_id',$d['alumno_id'])->update(['es_principal'=>false,'updated_at'=>now()]);
                    $vinculo=DB::table('alumno_tutor')->insertGetId($d+$ts);
                    \App\Services\Bitacora::registrar('tutor.vinculado','alumno_tutor',$vinculo,['alumno_id'=>$d['alumno_id'],'tutor_id'=>$d['tutor_id']]);
                    return;
                }
                $g = $this->grupoActivo((int)$d['grupo_id']);
                if ($modo==='inscripciones') {
                    if (DB::table('inscripciones as i')->join('grupos as g','g.id','=','i.grupo_id')->where('i.alumno_id',$d['alumno_id'])->where('g.ciclo_escolar_id',$g->ciclo_escolar_id)->where('i.estatus','Activa')->exists()) $this->error('alumno_id','El alumno ya tiene una inscripción activa en este ciclo.');
                    if ($g->capacidad!==null && DB::table('inscripciones')->where('grupo_id',$g->id)->where('estatus','Activa')->count()>=$g->capacidad) $this->error('grupo_id','El grupo alcanzó su capacidad.');
                    $inscripcion=DB::table('inscripciones')->insertGetId($d+['estatus'=>'Activa']+$ts);
                    \App\Services\Bitacora::registrar('inscripcion.creada','inscripciones',$inscripcion,['alumno_id'=>$d['alumno_id'],'grupo_id'=>$d['grupo_id']]);
                    return;
                }
                if (!DB::table('docentes')->where('id',$d['docente_id'])->where('estatus','Activo')->exists()) $this->error('docente_id','El docente debe estar activo.');
                if ($modo==='asignaciones-docentes') {
                    if (DB::table('grupo_docente')->where('grupo_id',$g->id)->where('docente_id',$d['docente_id'])->exists()) $this->error('docente_id','El docente ya está asignado al grupo.');
                    if ($d['tipo_asignacion']==='Titular' && DB::table('grupo_docente')->where('grupo_id',$g->id)->where('tipo_asignacion','Titular')->exists()) $this->error('tipo_asignacion','El grupo ya tiene titular.');
                    $asignacionId=DB::table('grupo_docente')->insertGetId($d+$ts); \App\Services\Bitacora::registrar('docente.asignado','grupo_docente',$asignacionId,['grupo_id'=>$g->id,'docente_id'=>$d['docente_id']]);
                    return;
                }
                if (!DB::table('materias')->where('id',$d['materia_id'])->where('activa',true)->exists()) $this->error('materia_id','La materia debe estar activa.');
                $asignacion = DB::table('grupo_materias')->where('grupo_id',$g->id)->where('materia_id',$d['materia_id'])->first();
                if ($asignacion) {
                    if ((int)$asignacion->docente_id !== (int)$d['docente_id'] && DB::table('horarios')->where('grupo_materia_id',$asignacion->id)->exists()) $this->error('materia_id','Retira primero los horarios de esta asignación antes de cambiar el docente.');
                    if (DB::table('calificaciones')->where('grupo_materia_id',$asignacion->id)->exists()) $this->error('materia_id','No se modifica una asignación con historial de calificaciones.');
                    DB::table('grupo_materias')->where('id',$asignacion->id)->update(['docente_id'=>$d['docente_id'],'updated_at'=>now()]);
                    \App\Services\Bitacora::registrar('materia.reasignada','grupo_materias',$asignacion->id,['docente_id'=>$d['docente_id']]);
                } else { $gmId=DB::table('grupo_materias')->insertGetId($d+$ts); \App\Services\Bitacora::registrar('materia.asignada','grupo_materias',$gmId,['grupo_id'=>$g->id,'docente_id'=>$d['docente_id'],'materia_id'=>$d['materia_id']]); }
            },3);
        } catch (UniqueConstraintViolationException $e) { $this->error('registro','Ya existe un registro con esos datos.'); }
        return redirect()->route('escolar.'.$modo)->with('exito','Operación guardada correctamente.');
    }

    public function estadoUsuario(Request $request, int $id)
    {
        abort_if($id===(int)$request->user()->id,403);
        $d=$request->validate(['activo'=>'required|boolean']);
        $u=User::findOrFail($id);
        abort_if($u->rol==='administrador',403);
        DB::transaction(function() use($u,$d) { $u->forceFill(['activo'=>(bool)$d['activo']])->save(); \App\Services\Bitacora::registrar('usuario.estado','users',$u->id,['activo'=>(bool)$d['activo']]); });
        return redirect()->route('escolar.usuarios')->with('exito','Estado actualizado.');
    }

    public function editarTutor(int $id)
    {
        $tutor=DB::table('tutores')->where('id',$id)->first();
        abort_unless($tutor,404);
        return response()->view('control-escolar.editar-tutor',compact('tutor'))->header('Cache-Control','private, no-store');
    }

    public function actualizarTutor(Request $request, int $id)
    {
        $d=$request->validate([
            'nombres'=>'required|string|max:100',
            'apellido_paterno'=>'required|string|max:60',
            'apellido_materno'=>'nullable|string|max:60',
            'telefono'=>'nullable|digits:10',
            'email'=>'nullable|email|max:150',
            'user_id'=>'prohibited',
        ]);
        unset($d['user_id']); // Incluso un valor vacío nunca modifica el vínculo.
        DB::transaction(function() use($id,$d) {
            $t=DB::table('tutores')->where('id',$id)->lockForUpdate()->first();
            abort_unless($t,404);
            $cambios=array_filter($d,fn($valor,$campo)=>$t->{$campo}!==$valor,ARRAY_FILTER_USE_BOTH);
            if ($cambios) {
                DB::table('tutores')->where('id',$id)->update($cambios+['updated_at'=>now()]);
                \App\Services\Bitacora::registrar('tutor.actualizado','tutores',$id,['campos'=>array_keys($cambios)]);
            }
        },3);
        return redirect()->route('escolar.tutores')->with('exito','Datos del tutor actualizados.');
    }

    public function cuentaTutor(Request $request, int $id)
    {
        $d=$request->validate(['user_id'=>['required','integer',Rule::exists('users','id')->where('rol','tutor')->where('activo',true),'unique:tutores,user_id']]);
        try {
            DB::transaction(function() use($id,$d) {
                $t=DB::table('tutores')->where('id',$id)->lockForUpdate()->first();
                abort_unless($t,404);
                if ($t->user_id!==null) $this->error('user_id','El tutor ya tiene una cuenta vinculada.');
                DB::table('tutores')->where('id',$id)->update(['user_id'=>$d['user_id'],'updated_at'=>now()]); \App\Services\Bitacora::registrar('cuenta.vinculada','tutores',$id,['user_id'=>$d['user_id']]);
            });
        } catch (UniqueConstraintViolationException $e) { $this->error('user_id','La cuenta ya está vinculada.'); }
        return redirect()->route('escolar.tutores')->with('exito','Cuenta vinculada.');
    }

    public function bajaInscripcion(Request $request, int $id)
    {
        $d=$request->validate(['estatus'=>'required|in:Baja,Finalizada']);
        DB::transaction(function() use($id,$d) {
            $i=DB::table('inscripciones')->where('id',$id)->lockForUpdate()->first();
            abort_unless($i,404);
            if ($i->estatus!=='Activa') $this->error('estatus','Solo se puede cerrar una inscripción activa.');
            DB::table('inscripciones')->where('id',$id)->update($d+['updated_at'=>now()]);
            \App\Services\Bitacora::registrar('inscripcion.cerrada','inscripciones',$id,['estatus'=>$d['estatus']]);
        });
        return redirect()->route('escolar.inscripciones')->with('exito','Inscripción cerrada. Se conserva el historial.');
    }

    public function desvincular(Request $request, int $id)
    {
        DB::transaction(function() use($id) { $v=DB::table('alumno_tutor')->where('id',$id)->lockForUpdate()->first(); abort_unless($v,404); DB::table('alumno_tutor')->where('id',$id)->delete(); \App\Services\Bitacora::registrar('tutor.desvinculado','alumno_tutor',$id,['alumno_id'=>$v->alumno_id,'tutor_id'=>$v->tutor_id]); });
        return redirect()->route('escolar.vinculos')->with('exito','Acceso del tutor a este alumno retirado.');
    }
}
