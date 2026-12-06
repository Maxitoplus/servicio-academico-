<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Bitacora;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class RecuperacionController extends Controller
{
    public function solicitud()
    {
        return response()->view('auth.recuperar')->header('Cache-Control', 'no-store');
    }

    public function enviar(Request $request)
    {
        $d = $request->validate(['email' => 'required|email|max:255']);
        $mensaje = 'Si la cuenta está habilitada, recibirás instrucciones para recuperar tu acceso.';
        // No registrar tokens en producción ni usar un transporte que no entregue correo.
        if (!app()->environment('local', 'testing') && in_array(config('mail.default'), ['log','array'], true)) {
            return back()->with('status', $mensaje);
        }
        try {
            Password::broker()->sendResetLink(['email' => $d['email'],'activo' => true]);
        } catch (\Throwable $e) {
            // No registrar el contenido de la excepción de transporte: puede incluir el enlace secreto.
            \Illuminate\Support\Facades\Log::warning('No fue posible enviar una solicitud de recuperación.');
        }
        return back()->with('status', $mensaje);
    }

    public function formulario(Request $request, string $token)
    {
        return response()->view('auth.restablecer', ['token' => $token,'email' => $request->query('email', '')])
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function restablecer(Request $request)
    {
        $d = $request->validate(['email' => 'required|email|max:255','token' => 'required|string|max:255','password' => ['required','string','confirmed','max:72',PasswordRule::min(12)->letters()->numbers()->mixedCase()]]);
        $resultado = DB::transaction(function () use ($d) {
            // Serializar solicitudes de recuperación de la misma cuenta.
            $u = User::where('email', $d['email'])->where('activo', true)->lockForUpdate()->first();
            if (!$u) {
                return Password::INVALID_USER;
            }
            return Password::broker()->reset($d + ['activo' => true], function (User $usuario, string $clave) {
                $usuario->forceFill(['password' => Hash::make($clave),'remember_token' => Str::random(60)])->save();
                // No cambiar ni desactivar TOTP o códigos de recuperación.
                Bitacora::registrar('usuario.password_recuperado', 'users', $usuario->id);
                event(new PasswordReset($usuario));
            });
        }, 3);
        if ($resultado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.']);
        }
        return redirect()->route('login')->with('status','Contraseña actualizada. Inicia sesión y completa la verificación de dos factores.');
    }
}
