<?php

/** Mantiene las horas registradas y no deduce horas de tareas históricas. */
function horariosEstadoOperativa(array $tarea, string $estado, string $hora): array {
    $inicio = $tarea['hora_inicio'] ?? null;
    $fin = $tarea['hora_fin'] ?? null;
    if ($estado === $tarea['estado']) return [$inicio, $fin];
    if ($estado === 'pendiente') return [null, null];
    if ($estado === 'en_proceso') return [$inicio ?: $hora, null];
    if ($estado === 'completado') return [$inicio, $hora];
    return [$inicio, $fin];
}
