<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class CatalogoController extends Controller
{
    private function definicion(string $catalogo): array
    {
        $def = match ($catalogo) {
            'ciclos' => ['ciclos_escolares', 'Ciclos escolares', [
                'nombre' => ['Nombre del ciclo', 'text', 20],
                'fecha_inicio' => ['Fecha de inicio', 'date'],
                'fecha_fin' => ['Fecha de fin', 'date'],
                'activo' => ['Estado', 'select', [1 => 'Activo', 0 => 'Inactivo']],
            ], ['nombre']],
            'grupos' => ['grupos', 'Grupos escolares', [
                'ciclo_escolar_id' => ['Ciclo escolar', 'select', DB::table('ciclos_escolares')->orderByDesc('fecha_inicio')->pluck('nombre', 'id')->all()],
                'grado' => ['Grado', 'number', 6],
                'nombre_grupo' => ['Nombre del grupo', 'text', 10],
                'capacidad' => ['Capacidad (opcional)', 'number', 65535, true],
            ], ['nombre_grupo']],
            'docentes' => ['docentes', 'Docentes', [
                'numero_empleado' => ['Número de empleado', 'text', 20],
                'nombres' => ['Nombres', 'text', 100],
                'apellidos' => ['Apellidos', 'text', 120],
                'email' => ['Correo (opcional)', 'email', 150, true],
                'estatus' => ['Estado', 'select', ['Activo' => 'Activo', 'Inactivo' => 'Inactivo']],
            ], ['numero_empleado', 'nombres', 'apellidos', 'email']],
            'materias' => ['materias', 'Materias', [
                'clave' => ['Clave', 'text', 20],
                'nombre' => ['Nombre', 'text', 100],
                'descripcion' => ['Descripción (opcional)', 'text', 255, true],
                'activa' => ['Estado', 'select', [1 => 'Activa', 0 => 'Inactiva']],
            ], ['clave', 'nombre']],
            default => abort(404),
        };

        return $def;
    }

    public function index(Request $request)
    {
        $catalogo = $request->route('catalogo');
        [$tabla, $titulo, $campos, $buscables] = $this->definicion($catalogo);
        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:120',
            'editar' => 'nullable|integer|min:1',
        ]);

        $query = DB::table($tabla);
        if (filled($filtros['buscar'] ?? null)) {
            $buscar = $filtros['buscar'];
            $query->where(function ($q) use ($buscables, $buscar) {
                foreach ($buscables as $campo) {
                    $q->orWhere($campo, 'like', '%'.$buscar.'%');
                }
            });
        }

        $registros = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $edicion = isset($filtros['editar'])
            ? DB::table($tabla)->where('id', $filtros['editar'])->first()
            : null;
        abort_if(isset($filtros['editar']) && !$edicion, 404);

        return view('catalogos.index', compact('catalogo', 'titulo', 'campos', 'registros', 'edicion'));
    }

    private function reglas(Request $request, string $catalogo, ?int $id = null): array
    {
        $unico = static function (string $tabla, string $campo) use ($id) {
            $regla = Rule::unique($tabla, $campo);
            return $id === null ? $regla : $regla->ignore($id);
        };

        return match ($catalogo) {
            'ciclos' => [
                'nombre' => ['required', 'string', 'max:20', $unico('ciclos_escolares', 'nombre')],
                'fecha_inicio' => ['required', 'date_format:Y-m-d'],
                'fecha_fin' => ['required', 'date_format:Y-m-d', 'after:fecha_inicio'],
                'activo' => ['required', 'boolean'],
            ],
            'grupos' => [
                'ciclo_escolar_id' => ['required', 'integer', 'exists:ciclos_escolares,id'],
                'grado' => ['required', 'integer', 'between:1,6'],
                'nombre_grupo' => ['required', 'string', 'max:10',
                    $unico('grupos', 'nombre_grupo')->where(fn ($q) => $q
                        ->where('ciclo_escolar_id', (int) $request->input('ciclo_escolar_id'))
                        ->where('grado', (int) $request->input('grado')))],
                'capacidad' => ['nullable', 'integer', 'between:1,65535'],
            ],
            'docentes' => [
                'numero_empleado' => ['required', 'string', 'max:20', $unico('docentes', 'numero_empleado')],
                'nombres' => ['required', 'string', 'max:100'],
                'apellidos' => ['required', 'string', 'max:120'],
                'email' => ['nullable', 'email', 'max:150'],
                'estatus' => ['required', Rule::in(['Activo', 'Inactivo'])],
            ],
            'materias' => [
                'clave' => ['required', 'string', 'max:20', $unico('materias', 'clave')],
                'nombre' => ['required', 'string', 'max:100', $unico('materias', 'nombre')],
                'descripcion' => ['nullable', 'string', 'max:255'],
                'activa' => ['required', 'boolean'],
            ],
            default => abort(404),
        };
    }

    public function store(Request $request)
    {
        $catalogo = $request->route('catalogo');
        [$tabla] = $this->definicion($catalogo);
        $datos = $request->validate($this->reglas($request, $catalogo));
        try {
            DB::transaction(function() use($tabla,$datos) { $id=DB::table($tabla)->insertGetId($datos + ['created_at' => now(), 'updated_at' => now()]); \App\Services\Bitacora::registrar('catalogo.creado',$tabla,$id); });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['registro' => 'Ya existe un registro con esos datos.']);
        }
        return redirect()->route($catalogo)->with('exito', 'Registro creado correctamente.');
    }

    public function update(Request $request)
    {
        $catalogo = $request->route('catalogo');
        [$tabla] = $this->definicion($catalogo);
        $id = (int) $request->route('id');
        abort_unless(DB::table($tabla)->where('id', $id)->exists(), 404);
        $datos = $request->validate($this->reglas($request, $catalogo, $id));

        try {
            DB::transaction(function () use ($catalogo, $tabla, $id, $datos) {
                $actual = DB::table($tabla)->where('id', $id)->lockForUpdate()->first();
                abort_unless($actual, 404);

                if ($catalogo === 'grupos') {
                    $tieneHistorial = DB::table('inscripciones')->where('grupo_id', $id)->exists()
                        || DB::table('grupo_materias')->where('grupo_id', $id)->exists()
                        || DB::table('grupo_docente')->where('grupo_id', $id)->exists();
                    if ($tieneHistorial && ((int) $actual->ciclo_escolar_id !== (int) $datos['ciclo_escolar_id']
                        || (int) $actual->grado !== (int) $datos['grado'])) {
                        throw ValidationException::withMessages(['grupo' => 'No se puede cambiar el ciclo o grado de un grupo con historial.']);
                    }
                    $ocupados = DB::table('inscripciones')->where('grupo_id', $id)->where('estatus', 'Activa')->count();
                    if (isset($datos['capacidad']) && (int) $datos['capacidad'] < $ocupados) {
                        throw ValidationException::withMessages(['capacidad' => 'La capacidad no puede ser menor a las inscripciones activas.']);
                    }
                }

                DB::table($tabla)->where('id', $id)->update($datos + ['updated_at' => now()]); \App\Services\Bitacora::registrar('catalogo.actualizado',$tabla,$id);
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['registro' => 'Ya existe un registro con esos datos.']);
        }
        return redirect()->route($catalogo)->with('exito', 'Registro actualizado correctamente.');
    }
}
