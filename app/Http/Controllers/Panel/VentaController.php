<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\StoreVentaRequest;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\VentaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function __construct(
        private readonly VentaService $ventaService,
    ) {}

    public function index(Request $request): View
    {
        $fecha = (string) $request->query('fecha', '');

        $ventas = Venta::with(['cliente.usuario', 'usuario', 'detalles.producto'])
            ->when($fecha !== '', fn ($q) => $q->whereDate('fecha', $fecha))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('panel.ventas.index', compact('ventas', 'fecha'));
    }

    public function create(): View
    {
        $productos = Producto::where('activo', true)
            ->where('stock', '>', 0)
            ->orderBy('nombre')
            ->get();

        return view('panel.ventas.create', compact('productos'));
    }

    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->ventaService->registrar(
                clienteId: isset($datos['cliente_id']) ? (int) $datos['cliente_id'] : null,
                usuarioId: (int) Auth::id(),
                items: $datos['items'],
                metodoPago: (string) $datos['metodo_pago'],
                referencia: $datos['referencia'] ?? null,
                observacion: $datos['observacion'] ?? null,
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['venta' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.ventas.index')
            ->with('exito', 'Venta registrada correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}