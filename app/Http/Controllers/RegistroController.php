<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RegistroRequest;
use App\Models\Usuario;
use App\Services\RegistroService;
use App\Services\SeguridadCuentaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegistroController extends Controller
{
    public function __construct(
        private readonly RegistroService $registroService,
        private readonly SeguridadCuentaService $seguridadService,
    ) {}

    public function create(): View
    {
        return view('publico.registro');
    }

    public function enviarCodigo(Request $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validate([
            'email'   => ['required', 'email:rfc', 'max:150'],
            'nombres' => ['required', 'string', 'max:80'],
        ]);

        $this->seguridadService->enviarCodigoRegistro(
            email: (string) $datos['email'],
            nombres: (string) $datos['nombres'],
        );

        $mensaje = 'Código de verificación enviado a su correo electrónico.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje])
            : back()->withInput()->with('exito', $mensaje);
    }

    public function confirmarCodigo(Request $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validate([
            'email'  => ['required', 'email:rfc', 'max:150'],
            'codigo' => ['required', 'string', 'digits:6'],
        ]);

        $this->seguridadService->confirmarCodigoRegistro(
            email: (string) $datos['email'],
            codigo: (string) $datos['codigo'],
        );

        $mensaje = 'Correo verificado correctamente. Ya puede completar su registro.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'verificado' => true])
            : back()->withInput()->with('exito', $mensaje);
    }

    public function store(RegistroRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        if (! $this->seguridadService->correoRegistroVerificado($datos['email'])) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Debe verificar su correo electrónico con el código de 6 dígitos antes de registrarse.']);
        }

        try {
            $resultado = $this->registroService->autorregistrar($datos);
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['email' => $this->extraerMensajeNegocio($e)]);
        }

        $this->seguridadService->consumirVerificacionRegistro($datos['email']);

        $usuario = Usuario::findOrFail((int) ($resultado->usuario_id ?? $resultado->id));

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('portal.membresia')
            ->with('exito', 'Registro completado. Bienvenido a StarFit.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}