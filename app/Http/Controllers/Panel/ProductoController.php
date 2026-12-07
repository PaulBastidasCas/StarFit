<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Support\PostgresErrorMapper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImagenRequest;
use App\Http\Requests\Panel\AjustarStockRequest;
use App\Http\Requests\Panel\StoreProductoRequest;
use App\Http\Requests\Panel\UpdateProductoRequest;
use App\Models\Producto;
use App\Services\ImagenService;
use App\Services\VentaService;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class ProductoController extends Controller
{
    public function __construct(
        private readonly VentaService $ventaService,
    ) {}

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $filtro = (string) $request->query('filtro', '');

        $productos = Producto::query()
            ->when($busqueda !== '', fn($q) => $q->where('nombre', 'ilike', "%{$busqueda}%"))
            ->when($filtro === 'bajo_stock', fn($q) => $q->whereColumn('stock', '<=', 'stock_minimo'))
            ->when($filtro === 'activos', fn($q) => $q->where('activo', true))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('panel.productos.index', compact('productos', 'busqueda', 'filtro'));
    }

    public function create(): View
    {
        return view('panel.productos.create');
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($datos): void {
                Producto::create([
                    'nombre'       => $datos['nombre'],
                    'precio'       => $datos['precio'],
                    'stock'        => (int) $datos['stock'],
                    'stock_minimo' => (int) $datos['stock_minimo'],
                    'activo'       => (bool) ($datos['activo'] ?? true),
                ]);
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['nombre' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.productos.index')
            ->with('exito', 'Producto registrado correctamente.');
    }

    public function edit(Producto $producto): View
    {
        return view('panel.productos.edit', compact('producto'));
    }

    public function update(UpdateProductoRequest $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($producto, $datos): void {
                $producto->update([
                    'nombre'       => $datos['nombre'],
                    'precio'       => $datos['precio'],
                    'stock_minimo' => (int) $datos['stock_minimo'],
                    'activo'       => (bool) ($datos['activo'] ?? false),
                ]);
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['nombre' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.productos.index')
            ->with('exito', 'Producto actualizado correctamente.');
    }

    public function ajustarStock(AjustarStockRequest $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->ventaService->ajustarStock(
                productoId: $producto->id,
                cantidad: (int) $datos['cantidad'],
                usuarioId: (int) Auth::id(),
                motivo: (string) $datos['motivo'],
            );
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['stock' => $this->extraerMensajeNegocio($e)]);
        }

        return back()->with('exito', 'Stock actualizado correctamente.');
    }

    public function actualizarFoto(ImagenRequest $request, Producto $producto, ImagenService $imagenes): RedirectResponse
    {
        try {
            $imagenes->reemplazar($producto, $request->file('imagen'), (int) Auth::id());
        } catch (Throwable $e) {
            // RNF-DIS-04: si Cloudinary no responde, se informa y el registro conserva su imagen anterior.
            report($e);

            return back()->withErrors([
                'imagen' => 'No se pudo subir la imagen en este momento. El registro conserva su imagen anterior; inténtalo más tarde.',
            ]);
        }

        return back()->with('exito', 'Foto del producto actualizada.');
    }

    public function quitarFoto(Producto $producto, ImagenService $imagenes): RedirectResponse
    {
        try {
            $imagenes->quitar($producto, (int) Auth::id());
        } catch (Throwable $e) {
            return back()->withErrors(['imagen' => PostgresErrorMapper::mensaje($e)]);
        }

        return back()->with('exito', 'Foto del producto eliminada.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        return PostgresErrorMapper::mensaje($e);
    }
}