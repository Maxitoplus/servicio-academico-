<?php

namespace Database\Seeders;

use App\Models\{Adeudo, Alumno, CicloEscolar, Docente, Grupo, Inscripcion, Materia, Pago, Tutor, User};
use App\Services\FolioPago;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuarios (el cast 'hashed' del modelo ya encripta la contraseña)
        $admin = User::firstOrCreate(['email' => 'admin@utt.edu.mx'], [
            'name' => 'Josué López Álvarez', 'password' => '12345678',
            'rol' => 'administrador', 'activo' => true,
        ]);
        $cajero = User::firstOrCreate(['email' => 'cajero@utt.edu.mx'], [
            'name' => 'Ángel Roberto Ibáñez', 'password' => '12345678',
            'rol' => 'cajero', 'activo' => true,
        ]);
        User::firstOrCreate(['email' => 'secretaria@utt.edu.mx'], [
            'name' => 'Secretaría Demo', 'password' => '12345678',
            'rol' => 'secretaria', 'activo' => true,
        ]);

        // 2. Ciclo y grupo
        $ciclo = CicloEscolar::firstOrCreate(['nombre' => '2026-2027'], [
            'fecha_inicio' => '2026-08-24', 'fecha_fin' => '2027-07-09', 'activo' => true,
        ]);
        $grupo = Grupo::firstOrCreate(
            ['ciclo_escolar_id' => $ciclo->id, 'grado' => 3, 'nombre_grupo' => 'A'],
            ['capacidad' => 30]
        );

        // 3. Docentes y materias
        $docentes = collect([['D001', 'María', 'López Ruiz'], ['D002', 'Carlos', 'Pérez Soto']])
            ->map(fn ($d) => Docente::firstOrCreate(['numero_empleado' => $d[0]],
                ['nombres' => $d[1], 'apellidos' => $d[2], 'estatus' => 'Activo']));

        foreach ([['MAT', 'Matemáticas'], ['ESP', 'Español']] as $i => $m) {
            $materia = Materia::firstOrCreate(['clave' => $m[0]], ['nombre' => $m[1], 'activa' => true]);
            $grupo->grupoMaterias()->firstOrCreate(
                ['materia_id' => $materia->id], ['docente_id' => $docentes[$i]->id]
            );
        }

        // 4. Alumnos con tutor, inscripción y adeudos
        $alumnos = [
            ['ALU-2026-001', 'Ana Sofía', 'Torres', 'Méndez', '2015-05-14'],
            ['ALU-2026-002', 'Luis', 'Martínez', 'Soto', '2015-03-02'],
            ['ALU-2026-003', 'Sofía', 'Ramírez', 'Cruz', '2015-09-21'],
        ];

        foreach ($alumnos as $a) {
            $alumno = Alumno::firstOrCreate(['matricula' => $a[0]], [
                'nombres' => $a[1], 'apellido_paterno' => $a[2],
                'apellido_materno' => $a[3], 'fecha_nacimiento' => $a[4], 'estatus' => 'Activo',
            ]);

            if ($alumno->tutores()->count() === 0) {
                $tutor = Tutor::create([
                    'nombres' => 'Tutor de ' . $a[1], 'apellido_paterno' => $a[2],
                    'telefono' => '8711234567', 'email' => strtolower($a[0]) . '@ejemplo.com',
                ]);
                $alumno->tutores()->attach($tutor->id, ['parentesco' => 'Padre', 'es_principal' => true]);
            }

            $insc = Inscripcion::firstOrCreate(
                ['alumno_id' => $alumno->id, 'grupo_id' => $grupo->id],
                ['fecha_inscripcion' => '2026-08-20', 'estatus' => 'Activa']
            );

            foreach (['2026-09', '2026-10', '2026-11'] as $mes) {
                Adeudo::firstOrCreate(
                    ['inscripcion_id' => $insc->id, 'concepto' => 'Colegiatura', 'periodo' => $mes],
                    ['importe' => 1500, 'fecha_vencimiento' => "$mes-10", 'estatus' => 'Pendiente']
                );
            }
        }

        // 5. Un pago de ejemplo ya cobrado (solo si no existe ninguno)
        if (Pago::count() === 0) {
            DB::transaction(function () use ($cajero) {
                $adeudo = Adeudo::where('concepto', 'Colegiatura')->where('periodo', '2026-09')->first();
                Pago::create([
                    'inscripcion_id' => $adeudo->inscripcion_id,
                    'adeudo_id' => $adeudo->id,
                    'folio' => FolioPago::siguiente(),
                    'concepto' => $adeudo->concepto,
                    'periodo' => $adeudo->periodo,
                    'importe' => $adeudo->importe,
                    'fecha_pago' => now(),
                    'metodo_pago' => 'Transferencia',
                    'estatus' => Pago::PAGADO,
                    'registrado_por' => $cajero->id,
                ]);
                $adeudo->update(['estatus' => 'Pagado']);
            });
        }
    }
}