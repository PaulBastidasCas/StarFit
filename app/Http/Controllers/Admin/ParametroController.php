<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateParametroRequest;
use App\Models\Parametro;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParametroController extends Controller
{
    public function index(): View
    {
        $parametros = Parametro::orderBy('clave')->get();

        return view('admin.parametros.index', compact('parametros'));
    }

    public function update(UpdateParametroRequest $request, Parametro $parametro): RedirectResponse
    {
        $valor = (string) $request->validated('valor');

        try {
            Transaccion::run((int) Auth::id(), static function () use ($parametro, $valor): void {
                $parametro->update(['valor' => $valor]);
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['parametro' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.parametros.index')
            ->with('exito', "Parámetro «{$parametro->clave}» actualizado correctamente.");
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}