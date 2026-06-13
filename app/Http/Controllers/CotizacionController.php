<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCotizacionRequest;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Empresa;
use App\Models\Producto;
use App\Services\CotizacionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Barryvdh\DomPDF\Facade\Pdf;

class CotizacionController extends Controller
{
    public function __construct(
        protected CotizacionService $cotizacionService
    ) {
        $this->middleware('permission:ver-cotizacion')->only(['index']);
        $this->middleware('permission:mostrar-cotizacion')->only(['show', 'pdf']);
        $this->middleware('permission:crear-cotizacion')->only(['create', 'store']);
    }

    public function index(): View
    {
        $cotizaciones = Cotizacion::with(['cliente.persona', 'usuario'])
            ->latest('id')
            ->paginate(10);

        $empresa = Empresa::with('moneda')->first();

        return view('cotizaciones.index', compact('cotizaciones', 'empresa'));
    }

    public function create(): View
    {
        $clientes = Cliente::with('persona')
            ->whereHas('persona', fn ($query) => $query->where('estado', 1))
            ->get();

        $productos = Producto::with(['marca.caracteristica', 'categoria.caracteristica', 'presentacione.caracteristica'])
            ->where('estado', 1)
            ->whereNotNull('precio')
            ->where('precio', '>', 0)
            ->get();

        $empresa = Empresa::with('moneda')->first();

        return view('cotizaciones.create', compact(
            'clientes',
            'productos',
            'empresa'
        ));
    }

    public function store(StoreCotizacionRequest $request): RedirectResponse
    {
        $cotizacion = $this->cotizacionService->crearCotizacion(
            $request->validated()
        );

        return redirect()
            ->route('cotizaciones.show', $cotizacion)
            ->with('success', 'Cotización registrada correctamente.');
    }

    public function show(Cotizacion $cotizacione): View
    {
        $cotizacion = $cotizacione->load([
            'cliente.persona',
            'usuario',
            'productos',
        ]);

        $empresa = Empresa::with('moneda')->first();

        return view('cotizaciones.show', compact(
            'cotizacion',
            'empresa'
        ));
    }
    public function pdf(Cotizacion $cotizacione)
    {
        $this->middleware('permission:mostrar-cotizacion');

        $cotizacion = $cotizacione->load([
            'cliente.persona.documento',
            'usuario',
            'productos',
        ]);

        $empresa = Empresa::with('moneda')->first();

        $pdf = Pdf::loadView('cotizaciones.pdf', compact(
            'cotizacion',
            'empresa'
        ));

        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('cotizacion-' . $cotizacion->numero . '.pdf');
    }
}