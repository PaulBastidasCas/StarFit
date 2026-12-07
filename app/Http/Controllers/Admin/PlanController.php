<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Http\Requests\ImagenRequest;
use App\Models\Beneficio;
use App\Models\Plan;
use App\Services\ImagenService;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $planes = Plan::with('beneficios')
            ->orderBy('duracion_dias')
            ->get();

        return view('admin.planes.index', compact('planes'));
    }

    public function create(): View
    {
        $beneficios = Beneficio::orderBy('nombre')->get();

        return view('admin.planes.create', compact('beneficios'));
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($datos): void {
                $plan = Plan::create([
                    'nombre'        => $datos['nombre'],
                    'descripcion'   => $datos['descripcion'] ?? null,
                    'duracion_dias' => (int) $datos['duracion_dias'],
                    'precio'        => $datos['precio'],
                    'activo'        => (bool) ($datos['activo'] ?? true),
                ]);

                $plan->beneficios()->sync($datos['beneficios'] ?? []);
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['nombre' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.planes.index')
            ->with('exito', 'Plan registrado correctamente.');
    }

    public function edit(Plan $plan): View
    {
        $plan->load('beneficios');
        $beneficios = Beneficio::orderBy('nombre')->get();

        return view('admin.planes.edit', compact('plan', 'beneficios'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($plan, $datos): void {
                $plan->update([
                    'nombre'        => $datos['nombre'],
                    'descripcion'   => $datos['descripcion'] ?? null,
                    'duracion_dias' => (int) $datos['duracion_dias'],
                    'precio'        => $datos['precio'],
                    'activo'        => (bool) ($datos['activo'] ?? false),
                ]);

                $plan->beneficios()->sync($datos['beneficios'] ?? []);
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['nombre' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.planes.index')
            ->with('exito', 'Plan actualizado correctamente.');
    }

    public function actualizarImagen(ImagenRequest $request, Plan $plan, ImagenService $imagenes): RedirectResponse
    {
        $imagenes->reemplazar($plan, $request->file('imagen'), (int) Auth::id());

        return back()->with('exito', 'Imagen del plan actualizada.');
    }

    public function quitarImagen(Plan $plan, ImagenService $imagenes): RedirectResponse
    {
        $imagenes->quitar($plan, (int) Auth::id());

        return back()->with('exito', 'Imagen del plan eliminada.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}