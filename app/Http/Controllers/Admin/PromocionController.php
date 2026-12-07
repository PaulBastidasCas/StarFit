<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePromocionRequest;
use App\Http\Requests\Admin\UpdatePromocionRequest;
use App\Http\Requests\ImagenRequest;
use App\Models\Plan;
use App\Models\Promocion;
use App\Services\ImagenService;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PromocionController extends Controller
{
    public function index(): View
    {
        $promociones = Promocion::with('plan')
            ->orderByDesc('fecha_inicio')
            ->paginate(15);

        return view('admin.promociones.index', compact('promociones'));
    }

    public function create(): View
    {
        $planes = Plan::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('admin.promociones.create', compact('planes'));
    }

    public function store(StorePromocionRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($datos): void {
                Promocion::create([
                    'plan_id'       => $datos['plan_id'] ?? null,
                    'titulo'        => $datos['titulo'],
                    'descripcion'   => $datos['descripcion'] ?? null,
                    'condiciones'   => $datos['condiciones'] ?? null,
                    'descuento_pct' => $datos['descuento_pct'] ?? null,
                    'fecha_inicio'  => $datos['fecha_inicio'],
                    'fecha_fin'     => $datos['fecha_fin'],
                    'activa'        => (bool) ($datos['activa'] ?? true),
                ]);
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['titulo' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.promociones.index')
            ->with('exito', 'Promoción registrada correctamente.');
    }

    public function edit(Promocion $promocion): View
    {
        $planes = Plan::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('admin.promociones.edit', compact('promocion', 'planes'));
    }

    public function update(UpdatePromocionRequest $request, Promocion $promocion): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($promocion, $datos): void {
                $promocion->update([
                    'plan_id'       => $datos['plan_id'] ?? null,
                    'titulo'        => $datos['titulo'],
                    'descripcion'   => $datos['descripcion'] ?? null,
                    'condiciones'   => $datos['condiciones'] ?? null,
                    'descuento_pct' => $datos['descuento_pct'] ?? null,
                    'fecha_inicio'  => $datos['fecha_inicio'],
                    'fecha_fin'     => $datos['fecha_fin'],
                    'activa'        => (bool) ($datos['activa'] ?? false),
                ]);
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['titulo' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.promociones.index')
            ->with('exito', 'Promoción actualizada correctamente.');
    }

    public function destroy(Promocion $promocion): RedirectResponse
    {
        try {
            Transaccion::run((int) Auth::id(), static function () use ($promocion): void {
                $promocion->delete();
            });
        } catch (DomainException | QueryException $e) {
            return back()->withErrors(['promocion' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.promociones.index')
            ->with('exito', 'Promoción eliminada correctamente.');
    }

    public function actualizarImagen(ImagenRequest $request, Promocion $promocion, ImagenService $imagenes): RedirectResponse
    {
        $imagenes->reemplazar($promocion, $request->file('imagen'), (int) Auth::id());

        return back()->with('exito', 'Imagen de la promoción actualizada.');
    }

    public function quitarImagen(Promocion $promocion, ImagenService $imagenes): RedirectResponse
    {
        $imagenes->quitar($promocion, (int) Auth::id());

        return back()->with('exito', 'Imagen de la promoción eliminada.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}