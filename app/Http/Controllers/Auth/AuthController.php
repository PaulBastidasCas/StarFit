<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\SeguridadCuentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly SeguridadCuentaService $seguridadService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = (string) $request->validated('email');

        if ($this->seguridadService->estaBloqueadoPorIntentos($email)) {
            return redirect()
                ->route('password.reset', ['email' => $email, 'tipo' => 'bloqueo'])
                ->withErrors(['codigo' => 'Cuenta bloqueada por múltiples intentos fallidos. Ingrese el código de 6 dígitos enviado a su correo para desbloquearla.']);
        }

        $credenciales = [
            'email'    => $email,
            'password' => $request->validated('password'),
            'activo'   => true,
        ];

        if (! Auth::attempt($credenciales, $request->boolean('remember'))) {
            $estado = $this->seguridadService->registrarIntentoFallidoLogin($email);

            if ($estado['bloqueado']) {
                return redirect()
                    ->route('password.reset', ['email' => $email, 'tipo' => 'bloqueo'])
                    ->withErrors(['codigo' => 'Superó el límite de intentos. Se envió un código de desbloqueo de 6 dígitos a su correo.']);
            }

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Credenciales inválidas o cuenta desactivada. Intentos restantes antes de bloqueo: {$estado['restantes']}.",
                ]);
        }

        $this->seguridadService->limpiarIntentosLogin($email);
        $request->session()->regenerate();

        return $request->user()->rol?->nombre === 'cliente'
            ? redirect()->intended(route('portal.membresia'))
            : redirect()->intended(route('panel.inicio'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('publico.inicio');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetCode(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ]);

        $email = mb_strtolower(trim((string) $datos['email']));
        $this->seguridadService->solicitarRecuperacionPassword($email);

        return redirect()
            ->route('password.reset', ['email' => $email, 'tipo' => 'recuperacion'])
            ->with('exito', 'Si el correo existe y está activo, recibirá un código de 6 dígitos para restablecer su contraseña.');
    }

    public function showResetPassword(Request $request): View
    {
        $tipo = $request->query('tipo') === 'bloqueo' ? 'bloqueo' : 'recuperacion';

        return view('auth.reset-password', [
            'email' => (string) $request->query('email', ''),
            'tipo'  => $tipo,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email'    => ['required', 'email', 'max:150'],
            'codigo'   => ['required', 'string', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'tipo'     => ['nullable', 'in:recuperacion,bloqueo'],
        ]);

        $this->seguridadService->restablecerPasswordConCodigo(
            email: (string) $datos['email'],
            codigo: (string) $datos['codigo'],
            nuevaPassword: (string) $datos['password'],
            tipo: (string) ($datos['tipo'] ?? 'recuperacion'),
        );

        return redirect()->route('login')
            ->with('exito', 'Contraseña actualizada correctamente. Ya puede iniciar sesión.');
    }
}