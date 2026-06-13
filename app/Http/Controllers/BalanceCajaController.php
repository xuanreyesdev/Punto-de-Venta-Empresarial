<?php

namespace App\Http\Controllers;

use App\DTOs\Caja\BalanceCajaFilterDTO;
use App\Models\Empresa;
use App\Models\User;
use App\Services\BalanceCajaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BalanceCajaController extends Controller
{
    public function __construct(
        protected BalanceCajaService $balanceCajaService
    ) {
        $this->middleware('permission:ver-balance-caja');
    }

    public function index(Request $request): View
    {
        $filters = BalanceCajaFilterDTO::fromRequest($request);

        $cajas = $this->balanceCajaService->obtenerCajasPaginadas($filters, 10);
        $resumen = $this->balanceCajaService->obtenerResumen($filters);
        $diagnostico = $this->balanceCajaService->obtenerDiagnostico($filters);

        $usuarios = User::orderBy('name')->get(['id', 'name']);
        $empresa = Empresa::with('moneda')->first();

        return view('balance-caja.index', compact(
            'filters',
            'cajas',
            'resumen',
            'diagnostico',
            'usuarios',
            'empresa'
        ));
    }
}