<?php

namespace App\Services;

use App\Models\Order;
use App\Models\DeliveryMan;
use App\Services\OrderAssignment\Logger\AssignmentLogger;
use App\Services\OrderAssignment\ScoreCalculator;
use App\Services\OrderAssignment\Filters\DistanceFilter;
use Illuminate\Support\Collection;
use App\Jobs\ProcessOrderAssignmentPhases;

/**
 * OrderAssignmentService - Orquestador de Asignación Rápida de 3 Fases
 *
 * Refactorizado para implementar la lógica de negocio avanzada.
 * El servicio ahora actúa como un orquestador que ejecuta un pipeline de filtros,
 * una fase de puntuación y despacha un Job para manejar la asignación asíncrona.
 *
 * @author SebasRG4
 * @version 2.1
 * @created 2025-10-16 (Fecha de la corrección final)
 */
class OrderAssignmentService
{
    protected array $preFilters;
    protected DistanceFilter $distanceFilter;
    protected ScoreCalculator $scoreCalculator;

    public function __construct(array $filters = [])
    {
        // 1. FILTROS DE ELIMINACIÓN (PRE-FILTROS)
        $this->preFilters = $filters ?: [
            new \App\Services\OrderAssignment\Filters\BasicFilters(),
            new \App\Services\OrderAssignment\Filters\WorkloadFilter(config('order_assignment.max_total_orders', 2)),
            new \App\Services\OrderAssignment\Filters\BalanceFilter(),
        ];

        // 2. FILTRO DE DATOS (NO ELIMINA, SÓLO CALCULA)
        $this->distanceFilter = app(DistanceFilter::class);

        // 3. CALCULADORA DE PUNTUACIÓN
        $this->scoreCalculator = new ScoreCalculator();
    }

    /**
     * Método principal que orquesta el INICIO del proceso de asignación.
     * Su única responsabilidad ahora es filtrar, puntuar y despachar el Job.
     *
     * @param Order $order La orden que necesita un repartidor.
     * @return array Un array con el estado del INICIO del proceso.
     */
    public function assignOrderToBestCandidate(Order $order): array
    {
        AssignmentLogger::log("================== INICIO ASIGNACIÓN ORDEN #{$order->id} ==================");

        // --- VALIDACIÓN DE INTEGRIDAD (Conservada de tu código original) ---
        $this->runIntegrityChecks();

        // --- A. FASE DE PRE-FILTROS ---
        $candidates = $this->runPreFilters($order);

        // --- B. PUNTO DE BLINDAJE ---
        if ($candidates->isEmpty()) {
            AssignmentLogger::log("FALLO PRE-FILTROS: No quedaron candidatos válidos para la orden #{$order->id}.");
            return ['status' => 'manual_assignment_required', 'reason' => 'no_initial_candidates'];
        }

        // --- C. FASE DE PUNTUACIÓN (CÁLCULO DE IP) ---
        AssignmentLogger::log("PUNTUACIÓN: Calculando ETA y Puntuación para " . $candidates->count() . " candidatos.");
        
        // Usamos una nueva función en DistanceFilter para solo calcular y adjuntar el ETA.
        $candidatesWithEta = $this->distanceFilter->calculateEtaForCandidates($candidates, $order);
        
        if ($candidatesWithEta->isEmpty()) {
            AssignmentLogger::log("FALLO DISTANCIA: Ningún candidato dentro del rango o error en Mapbox para la orden #{$order->id}.");
            return ['status' => 'manual_assignment_required', 'reason' => 'distance_filter_failed'];
        }
        
        // Usamos el ScoreCalculator para obtener el Índice de Prioridad (IP).
        $rankedCandidates = $this->scoreCalculator->calculateScores($candidatesWithEta);

        // --- D. ORDENAMIENTO ---
        $rankedCandidates = $rankedCandidates->sortByDesc('priority_score')->values();
        AssignmentLogger::log("PUNTUACIÓN COMPLETA: Lista ordenada por IP: " . $rankedCandidates->pluck('id')->implode(', '));

        // --- E. DESPACHO DEL JOB ASÍNCRONO ---
        try {

            // De la lista de candidatos ordenados, tomamos solo al primero (el mejor).
            // El Job espera un objeto DeliveryMan, no una Colección.
            $bestCandidate = $rankedCandidates->first();

            if ($bestCandidate) {
                // Ahora sí, despachamos el Job con el único y mejor candidato.
                ProcessOrderAssignmentPhases::dispatch($order, $bestCandidate);
                
                AssignmentLogger::log("JOB DESPACHADO: Proceso de asignación para la orden #{$order->id} iniciado en segundo plano para el candidato #{$bestCandidate->id}.");
                
                // El estado de la orden sigue siendo 'pending'. El Job se encargará de cambiarlo.
                return ['status' => 'assignment_started', 'reason' => 'job_dispatched'];
            } else {
                // Este caso no debería ocurrir si las validaciones anteriores funcionan, pero es un buen blindaje.
                AssignmentLogger::log("ERROR CRÍTICO: La lista final de candidatos estaba vacía. No se puede despachar el Job para la orden #{$order->id}.");
                return ['status' => 'manual_assignment_required', 'reason' => 'no_final_candidate'];
            }

            
        } catch (\Exception $e) {
            // Este log ahora registrará cualquier otro error inesperado.
            AssignmentLogger::log("ERROR CRÍTICO AL DESPACHAR JOB para orden #{$order->id}: " . $e->getMessage());
            return ['status' => 'manual_assignment_required', 'reason' => 'job_dispatch_failed'];
        }
    }

    /**
     * Ejecuta la cadena de pre-filtros (Basic, Workload, Balance).
     */
    private function runPreFilters(Order $order): Collection
    {
        // Obtenemos los repartidores de la zona como punto de partida.
        $candidates = DeliveryMan::with(['wallet', 'last_location'])
            ->where('zone_id', $order->store->zone_id)
            ->get();
            
        AssignmentLogger::log("PRE-FILTROS: " . $candidates->count() . " candidatos iniciales en la zona {$order->store->zone_id}.");

        foreach ($this->preFilters as $filter) {
            $candidates = $filter->handle($candidates, $order);
            // La lógica de logging ya está dentro de cada filtro, por lo que no es necesario loguear aquí.
        }

        return $candidates;
    }

    /**
     * Ejecuta validaciones de integridad del sistema.
     * (Lógica conservada y encapsulada de tu versión original).
     */
    private function runIntegrityChecks(): void
    {
        $inconsistentCount = DeliveryMan::whereRaw('
            current_orders != (
                SELECT COUNT(*) FROM orders 
                WHERE delivery_man_id = delivery_men.id
                AND order_status IN ("confirmed", "processing", "picked_up", "out_for_delivery", "handover")
            )
        ')->count();
        
        if ($inconsistentCount > 0) {
            AssignmentLogger::log("[WARNING] {$inconsistentCount} repartidores con current_orders inconsistente. Ejecutar: php artisan deliverymen:sync-current-orders");
        }
    }
}