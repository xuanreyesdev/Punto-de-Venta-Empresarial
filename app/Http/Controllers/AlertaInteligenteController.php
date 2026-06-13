<?php

namespace App\Http\Controllers;

use App\DTOs\Alerta\AlertaFilterDTO;
use App\Models\Empresa;
use App\Services\AlertaInteligenteService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Pagination\Paginator as PaginationPaginator;
use Illuminate\Support\Collection;

class AlertaInteligenteController extends Controller
{
    public function __construct(
        protected AlertaInteligenteService $alertaInteligenteService
    ) {
        $this->middleware('permission:ver-alerta-inteligente');
    }

    public function index(Request $request): View
    {
        $filters = AlertaFilterDTO::fromRequest($request);

        $alertasCollection = $this->alertaInteligenteService->obtenerAlertas($filters);

        $alertas = $this->paginarCollection(
            collection: $alertasCollection,
            perPage: 15,
            pageName: 'page'
        )->appends($request->query());

        $resumen = $this->alertaInteligenteService->obtenerResumen($filters);
        $diagnostico = $this->alertaInteligenteService->obtenerDiagnostico($filters);
        $empresa = Empresa::with('moneda')->first();

        return view('alertas.index', compact(
            'filters',
            'alertas',
            'resumen',
            'diagnostico',
            'empresa'
        ));
    }

    private function paginarCollection(
        Collection $collection,
        int $perPage = 15,
        string $pageName = 'page'
    ): LengthAwarePaginator {
        $page = PaginationPaginator::resolveCurrentPage($pageName);

        $items = $collection
            ->slice(($page - 1) * $perPage, $perPage)
            ->values();

        return new Paginator(
            $items,
            $collection->count(),
            $perPage,
            $page,
            [
                'path' => PaginationPaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        );
    }
}