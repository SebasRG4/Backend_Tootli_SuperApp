<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Parámetros del Sistema de Asignación de Órdenes
    |--------------------------------------------------------------------------
    |
    | Aquí se definen todos los parámetros de negocio para el orquestador de
    | asignación. Modificar estos valores permite ajustar el comportamiento
    | del sistema sin cambiar el código fuente.
    |
    */

    /**
     * Lógica de Filtros
     */
    'max_total_orders' => env('ASSIGNMENT_MAX_ORDERS', 2), // Límite de órdenes totales (activas + reservadas) por repartidor.

    /**
     * Parámetros del Índice de Prioridad (IP) - Usados en ScoreCalculator
     */
    'scoring' => [
        'weight_eta' => env('ASSIGNMENT_WEIGHT_ETA', 0.50),           // 50%
        'weight_workload' => env('ASSIGNMENT_WEIGHT_WORKLOAD', 0.40),    // 40%
        'weight_type' => env('ASSIGNMENT_WEIGHT_TYPE', 0.05),          // 5%
        'weight_acceptance' => env('ASSIGNMENT_WEIGHT_ACCEPTANCE', 0.05),  // 5%

        // ETA máximo en segundos. Por encima de este valor, la puntuación de ETA es 0. (30 minutos)
        'max_eta_seconds' => env('ASSIGNMENT_MAX_ETA_SECONDS', 1800),
    ],

    /**
     * Parámetros de la Fase 1: Asignación Paralela (Top N)
     */
    'phase_1' => [
        // Número de candidatos con el IP más alto que recibirán la oferta simultáneamente.
        'candidates_count' => env('ASSIGNMENT_PHASE1_CANDIDATES', 3),

        // Duración en segundos que el sistema esperará una aceptación en esta fase.
        'duration_seconds' => env('ASSIGNMENT_PHASE1_DURATION', 10),
    ],

    /**
     * Parámetros de la Fase 2: Cascada de Reserva Rápida
     */
    'phase_2' => [
        // Duración en segundos que cada candidato individual tiene para aceptar la oferta.
        'duration_per_candidate_seconds' => env('ASSIGNMENT_PHASE2_DURATION_PER_CANDIDATE', 15),

        // Bono fijo base (en tu moneda local) que se añade a la oferta en esta fase.
        // Puede ser incrementado en la lógica si se desea.
        'base_bonus' => env('ASSIGNMENT_PHASE2_BONUS', 1.00),
    ],

    /**
     * Parámetros de la Fase 3: Asignación Masiva con Bono de Urgencia
     */
    'phase_3' => [
        // Duración en segundos para la oferta masiva de "todo o nada".
        'duration_seconds' => env('ASSIGNMENT_PHASE3_DURATION', 10),
        
        // Costo base de operación por pedido. Se usa para calcular la ganancia bruta.
        'base_operation_cost' => env('ASSIGNMENT_BASE_OPERATION_COST', 2.00),

        // Porcentaje de la ganancia bruta que se ofrecerá como bono de urgencia. (0.30 = 30%)
        'urgency_bonus_percentage' => env('ASSIGNMENT_URGENCY_BONUS_PERCENTAGE', 0.30),

        // Límite máximo del bono para no perder dinero. No puede exceder este % de la ganancia. (0.80 = 80%)
        'max_bonus_profit_cap' => env('ASSIGNMENT_MAX_BONUS_PROFIT_CAP', 0.80),
    ],
];