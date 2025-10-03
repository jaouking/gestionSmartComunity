<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pago;
use App\Models\Egreso;
use Carbon\Carbon;

class ConciliacionController extends Controller
{
    public function index(Request $request)
    {
        // Obtener el mes y año del filtro, por defecto el mes actual
        $mesSeleccionado = $request->get('mes', Carbon::now()->format('Y-m'));
        $fechaInicio = Carbon::createFromFormat('Y-m', $mesSeleccionado)->startOfMonth();
        $fechaFin = Carbon::createFromFormat('Y-m', $mesSeleccionado)->endOfMonth();

        // Obtener ingresos del mes seleccionado (pagos confirmados con monto > 0)
        $ingresos = Pago::where('estado', 'confirmado')
            ->where('monto_pagado', '>', 0)
            ->whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->with(['apartamento', 'reciboGastoComun'])
            ->orderBy('fecha_pago', 'desc')
            ->get();

        // Obtener egresos del mes seleccionado
        $egresos = Egreso::whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->orderBy('fecha', 'desc')
            ->get();

        // Calcular totales
        $totalIngresos = $ingresos->sum('monto_pagado');
        $totalEgresos = $egresos->sum('monto');
        $balance = $totalIngresos - $totalEgresos;

        // Obtener lista de meses disponibles para el filtro
        $mesesDisponibles = $this->obtenerMesesDisponibles();

        return view('conciliacion.index', compact(
            'ingresos', 
            'egresos', 
            'totalIngresos', 
            'totalEgresos', 
            'balance', 
            'mesSeleccionado',
            'mesesDisponibles'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nro_factura' => 'required|string|max:255',
            'fecha' => 'required|date',
            'monto' => 'required|numeric|min:0.01',
            'descripcion' => 'nullable|string'
        ]);

        Egreso::create($request->only(['nro_factura', 'fecha', 'monto', 'descripcion']));

        return redirect()->route('conciliacion.index')
            ->with('success', 'Egreso registrado exitosamente.');
    }

    public function destroy($id)
    {
        $egreso = Egreso::findOrFail($id);
        $egreso->delete();

        return redirect()->route('conciliacion.index')
            ->with('success', 'Egreso eliminado exitosamente.');
    }

    private function obtenerMesesDisponibles()
    {
        // Obtener el rango de fechas desde el primer pago hasta ahora
        $primerPago = Pago::where('estado', 'confirmado')
            ->where('monto_pagado', '>', 0)
            ->orderBy('fecha_pago', 'asc')
            ->first();
        
        $primerEgreso = Egreso::orderBy('fecha', 'asc')->first();
        
        // Determinar la fecha más antigua
        $fechaInicio = Carbon::now()->startOfMonth();
        
        if ($primerPago && $primerEgreso) {
            $fechaInicio = Carbon::parse($primerPago->fecha_pago)->lt(Carbon::parse($primerEgreso->fecha)) 
                ? Carbon::parse($primerPago->fecha_pago) 
                : Carbon::parse($primerEgreso->fecha);
        } elseif ($primerPago) {
            $fechaInicio = Carbon::parse($primerPago->fecha_pago);
        } elseif ($primerEgreso) {
            $fechaInicio = Carbon::parse($primerEgreso->fecha);
        }
        
        $fechaInicio = $fechaInicio->startOfMonth();
        $fechaFin = Carbon::now()->endOfMonth();
        
        $meses = [];
        $fecha = $fechaFin->copy();
        
        while ($fecha->gte($fechaInicio)) {
            $meses[] = [
                'valor' => $fecha->format('Y-m'),
                'texto' => $fecha->locale('es')->isoFormat('MMMM YYYY')
            ];
            $fecha->subMonth();
        }
        
        return $meses;
    }
}
