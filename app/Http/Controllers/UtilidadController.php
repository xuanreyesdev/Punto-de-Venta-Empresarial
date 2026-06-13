<?php

namespace App\Http\Controllers;

use App\DTOs\Utilidad\UtilidadFilterDTO;
use App\Models\Empresa;
use App\Services\UtilidadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class UtilidadController extends Controller
{
    public function __construct(
        protected UtilidadService $utilidadService
    ) {
        $this->middleware('permission:ver-utilidad');
    }

    public function index(Request $request): View
    {
        $filters = UtilidadFilterDTO::fromRequest($request);

        $resumen = $this->utilidadService->obtenerResumen($filters);
        $porProducto = $this->utilidadService->utilidadPorProductoPaginado($filters, 10);
        $porCategoria = $this->utilidadService->utilidadPorCategoriaPaginado($filters, 5);
        $porMarca = $this->utilidadService->utilidadPorMarcaPaginado($filters, 5);
        $porCliente = $this->utilidadService->utilidadPorClientePaginado($filters, 5);
        $porVendedor = $this->utilidadService->utilidadPorVendedorPaginado($filters, 5);
        $indicadores = $this->utilidadService->obtenerIndicadoresGestion($filters);
        $diagnostico = $this->utilidadService->obtenerDiagnostico($filters);
        $tendenciaDiaria = $this->utilidadService->utilidadPorDia($filters);
        $topProductosUtilidad = $this->utilidadService->topProductosPorUtilidad($filters, 5);
        $productosMenorMargen = $this->utilidadService->productosConMenorMargen($filters, 5);

        $empresa = Empresa::with('moneda')->first();

        return view('utilidad.index', compact(
            'filters',
            'resumen',
            'porProducto',
            'porCategoria',
            'porMarca',
            'porCliente',
            'porVendedor',
            'indicadores',
            'diagnostico',
            'tendenciaDiaria',
            'topProductosUtilidad',
            'productosMenorMargen',
            'empresa'
        ));
    }
}