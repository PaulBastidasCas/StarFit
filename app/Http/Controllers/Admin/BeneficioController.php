<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBeneficioRequest;
use App\Http\Requests\Admin\UpdateBeneficioRequest;
use App\Models\Beneficio;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BeneficioController extends Controller
{
    public function index(): View
    {
        $beneficios = Beneficio::withCount('planes')
            ->orderBy('nombre')
            ->get();

        return view('admin.beneficios.index', compact('beneficios'));
    }

    public function create(): View
    {
        return view('admin.beneficios.create');
    }

    public function store(StoreBeneficioRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($datos): void {
                Beneficio::create([
                    'nombre'         => $datos['nombre'],
                    'descripcion'    => $datos['descripcion'] ?? null,
                    'es_zona_humeda' => (bool) ($datos['es_zona_humeda'] ?? false),
                ]);
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['nombre' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.beneficios.index')
            ->with('exito', 'Beneficio registrado correctamente.');
    }

    public function edit(Beneficio $beneficio): View
    {
        return view('admin.beneficios.edit', compact('beneficio'));
    }

    public function update(UpdateBeneficioRequest $request, Beneficio $beneficio): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($beneficio, $datos): void {
                $beneficio->update([
                    'nombre'         => $datos['nombre'],
                    'descripcion'    => $datos['descripcion'] ?? null,
                    'es_zona_humeda' => (bool) ($datos['es_zona_humeda'] ?? false),
                ]);
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['nombre' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.beneficios.index')
            ->with('exito', 'Beneficio actualizado correctamente.');
    }

    public function destroy(Beneficio $beneficio): RedirectResponse
    {
        try {
            Transaccion::run((int) Auth::id(), static function () use ($beneficio): void {
                $beneficio->planes()->detach();
                $beneficio->delete();
            });
        } catch (DomainException|QueryException $e) {
            return back()->withErrors(['beneficio' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.beneficios.index')
            ->with('exito', 'Beneficio eliminado correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}