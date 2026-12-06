<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Bitacora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class UsuarioController extends Controller
{
    private function editable(Request $request, User $usuario): void
    {
        abort_if($usuario->rol === 'administrador' || (int) $usuario->id === (int) $request->user()->id, 403);
    }

    public function edit(Request $request, User $usuario)
    {
        $this->editable($request, $usuario);
        return response()->view('usuarios.editar', compact('usuario'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, User $usuario)
    {
        $this->editable($request, $usuario);
        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required','string','email','max:255',Rule::unique('users', 'email')->ignore($usuario->id)],
            'rol' => 'prohibited', 'activo' => 'prohibited', 'password' => 'prohibited',
        ]);
        try {
            DB::transaction(function () use ($request, $usuario, $datos) {
                $actual = User::query()->lockForUpdate()->findOrFail($usuario->id);
                $this->editable($request, $actual);
                $actual->fill(['name' => $datos['name'],'email' => $datos['email']]);
                if ($actual->isDirty('email')) {
                    $actual->email_verified_at = null;
                }
                $campos = array_values(array_intersect(['name','email'], array_keys($actual->getDirty())));
                if ($campos) {
                    $actual->save();
                    Bitacora::registrar('usuario.editado', 'users', $actual->id, ['campos' => $campos]);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['email' => 'El correo ya pertenece a otra cuenta.']);
        }
        return redirect()->route('escolar.usuarios')->with('exito', 'Datos de la cuenta actualizados.');
    }
}
