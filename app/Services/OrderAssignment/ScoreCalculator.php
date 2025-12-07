<?php

namespace App\Services\OrderAssignment;

use Illuminate\Support\Collection;
use App\Models\DeliveryMan;
use App\Services\OrderAssignment\Logger\AssignmentLogger;

/**
 * Class ScoreCalculator
 * 
 * Calcula el "Índice de Prioridad" (IP) para una lista de repartidores candidatos.
 * El objetivo es normalizar diferentes métricas (ETA, carga, tipo, etc.) a una escala
 * comparable (0-1) y luego aplicar pesos para obtener una puntuación final.
 * 
 * @author SebasRG4
 * @created 2025-10-13
 */
class ScoreCalculator
{
    // --- PESOS CONFIGURABLES PARA EL ÍNDICE DE PRIORIDAD (IP) ---
    // La suma de estos pesos debe ser 1.0 para un cálculo ponderado estándar.
    private const WEIGHT_ETA = 0.50;      // 50% de importancia al tiempo de llegada
    private const WEIGHT_WORKLOAD = 0.40; // 40% de importancia a la carga de trabajo
    private const WEIGHT_TYPE = 0.05;     // 5% de importancia al tipo de repartidor (propio vs. freelance)
    private const WEIGHT_ACCEPTANCE = 0.05; // 5% de importancia a la tasa de aceptación

    // --- PARÁMETROS DE NORMALIZACIÓN ---
    // ETA máximo en segundos. Cualquier ETA por encima de esto recibe una puntuación de 0.
    // 1800 segundos = 30 minutos.
    private const MAX_ETA_SECONDS = 1800; 

    /**
     * Método principal que calcula y asigna el 'priority_score' a cada candidato.
     *
     * @param Collection $candidatesWithEta Colección de candidatos, cada uno con un atributo 'eta_seconds'.
     * @return Collection La misma colección, pero con el atributo 'priority_score' añadido a cada repartidor.
     */
    public function calculateScores(Collection $candidatesWithEta): Collection
    {
        AssignmentLogger::log("ScoreCalculator: Iniciando cálculo de IP para " . $candidatesWithEta->count() . " candidatos.");

        if ($candidatesWithEta->isEmpty()) {
            return $candidatesWithEta;
        }

        return $candidatesWithEta->map(function ($candidateData) {
            
            $deliveryMan = $candidateData['delivery_man'];
            $etaSeconds = $candidateData['eta_seconds'];

            // 1. Normalizar cada factor a una puntuación de 0 a 1.
            $etaScore = $this->normalizeEta($etaSeconds);
            $workloadScore = $this->normalizeWorkload($deliveryMan);
            $typeScore = $this->normalizeType($deliveryMan);
            $acceptanceScore = $this->normalizeAcceptanceRate($deliveryMan);

            // 2. Calcular el Índice de Prioridad (IP) final aplicando los pesos.
            $priorityScore =
                ($etaScore * self::WEIGHT_ETA) +
                ($workloadScore * self::WEIGHT_WORKLOAD) +
                ($typeScore * self::WEIGHT_TYPE) +
                ($acceptanceScore * self::WEIGHT_ACCEPTANCE);

            // 3. Asignar la puntuación final al objeto del repartidor.
            // Se multiplica por 100 para tener un número más legible (ej. 85.72 en lugar de 0.8572).
            $deliveryMan->priority_score = round($priorityScore * 100, 2);

            AssignmentLogger::log("  → ID {$deliveryMan->id}: ETA={$etaSeconds}s (Score: {$etaScore}), Workload={$deliveryMan->current_orders} (Score: {$workloadScore}). IP Final = {$deliveryMan->priority_score}");

            return $deliveryMan;
        });
    }

    /**
     * Normaliza el ETA. Un ETA más bajo resulta en una puntuación más alta.
     * La puntuación es inversamente proporcional al tiempo.
     *
     * @param int $etaSeconds Tiempo de llegada en segundos.
     * @return float Puntuación entre 0 y 1.
     */
    private function normalizeEta(int $etaSeconds): float
    {
        if ($etaSeconds > self::MAX_ETA_SECONDS) {
            return 0.0; // Puntuación cero si el tiempo es demasiado alto.
        }
        // Fórmula de decaimiento: a medida que el ETA aumenta, la puntuación disminuye.
        // Un ETA de 0s da un score de 1. Un ETA de 1800s da un score cercano a 0.
        return 1 - ($etaSeconds / self::MAX_ETA_SECONDS);
    }

    /**
     * Normaliza la carga de trabajo. Menos órdenes activas resulta en una puntuación más alta.
     *
     * @param DeliveryMan $deliveryMan
     * @return float Puntuación entre 0 y 1.
     */
    private function normalizeWorkload(DeliveryMan $deliveryMan): float
    {
        $currentOrders = $deliveryMan->current_orders ?? 0;

        // Puntuación máxima si el repartidor está completamente libre.
        if ($currentOrders == 0) {
            return 1.0;
        }
        // Puntuación media si tiene 1 orden (aún puede aceptar otra).
        if ($currentOrders == 1) {
            return 0.5;
        }
        // Puntuación cero si ya está en su límite o por encima.
        return 0.0;
    }

    /**
     * Normaliza el tipo de repartidor. Se da prioridad a los repartidores "propios".
     *
     * @param DeliveryMan $deliveryMan
     * @return float Puntuación (1.0 para 'propio', 0.7 para 'freelance').
     */
    private function normalizeType(DeliveryMan $deliveryMan): float
    {
        // Asume que tienes un campo 'employment_type' en tu modelo DeliveryMan.
        // Si el campo no existe o es diferente, ajusta esta lógica.
        $type = $deliveryMan->employment_type ?? 'freelance';

        return $type === 'propio' ? 1.0 : 0.7;
    }

    /**
     * Normaliza la tasa de aceptación. Una tasa más alta es mejor.
     *
     * @param DeliveryMan $deliveryMan
     * @return float La tasa de aceptación como una puntuación directa (0 a 1).
     */
    private function normalizeAcceptanceRate(DeliveryMan $deliveryMan): float
    {
        // Asume que tienes un campo 'acceptance_rate' (ej. 0.95) en tu modelo.
        // Si no existe, devuelve una puntuación neutral de 0.8 para no penalizar.
        return $deliveryMan->acceptance_rate ?? 0.8;
    }
}