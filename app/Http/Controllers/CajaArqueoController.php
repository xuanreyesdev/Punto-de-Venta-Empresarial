<?php

namespace App\Http\Controllers;

use App\Http\Requests\CerrarCajaArqueoRequest;
use App\Models\Caja;
use App\Models\Empresa;
use App\Services\CajaArqueoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class CajaArqueoController extends Controller
{
    public function __construct(
        protected CajaArqueoService $cajaArqueoService
    ) {
        $this->middleware('permission:cerrar-caja');
    }

    public function show(Caja $caja): View
    {
        $this->authorizeCaja($caja);

        $resumen = $this->cajaArqueoService->calcularResumen($caja);
        $empresa = Empresa::with('moneda')->first();

        return view('cajas.arqueo', compact('caja', 'resumen', 'empresa'));
    }

    public function store(CerrarCajaArqueoRequest $request, Caja $caja): RedirectResponse
    {
        $this->authorizeCaja($caja);

        try {
            $this->cajaArqueoService->cerrarConArqueo($caja, $request->validated());

            return redirect()
                ->route('balance-caja.index')
                ->with('success', 'Caja cerrada correctamente con arqueo.');
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    private function authorizeCaja(Caja $caja): void
    {
        $user = Auth::user();

        if (!$user->hasRole('administrador') && (int) $caja->user_id !== (int) $user->id) {
            abort(403);
        }
    }
}