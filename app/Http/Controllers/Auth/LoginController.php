<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Http\Controllers\Auth\LogController;
use App\Models\EMPLTABLE;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function username()
    {
        return 'EMAIL';
    }
    //675
    protected function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials = $request->only('email', 'password');
        $user = EMPLTABLE::withValidCredentials(
            $credentials['email'],
            $credentials['password']
        );

        // Si existe, iniciar sesión
        if ($user) {
            //$remember = $request->filled('remember'); //sse pasará también a la función login esto
            Auth::login($user); // <-- inicia sesión manual

            // Guardar en sesión antes de nada más: el layout lo necesita en todas las páginas
            session()->put('usuario', self::datosUsuario($user));

            // El registro de accesos (NAT_SIR_LOGS + geolocalización) no debe impedir el login
            try {
                LogController::setRegistroEntrada($credentials['email'], '0.1', '0.2', 1);
            } catch (\Throwable $e) {
                report($e);
            }

            $request->session()->regenerate();
            session()->flash('success', '¡Has accedido correctamente!');
            return redirect()->intended($this->redirectTo);
        }

        // Si no existe, error
        throw ValidationException::withMessages([
            'email' => ['Estas credenciales no coinciden con nuestros registros.'],
        ]);
    }

    /** Datos del empleado que se guardan en session('usuario'). */
    public static function datosUsuario(EMPLTABLE $user): array
    {
        return [
            'EMPLID'         => $user->EMPLID,
            'NAME'           => $user->NAME,
            'DIMENSION'      => $user->DIMENSION,
            'PBAUSERPROFILE' => $user->PBAUSERPROFILE,
        ];
    }
}
