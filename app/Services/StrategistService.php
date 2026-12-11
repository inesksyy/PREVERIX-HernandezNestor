<?php
declare(strict_types=1);

final class StrategistService
{
    public function __construct(private PreverixRepository $repo) {}

    public function validatePlanStructure(array $plan): array
    {
        if (!isset($plan['plan_r01']) || !is_array($plan['plan_r01'])) throw new InvalidArgumentException('El plan no contiene plan_r01.');
        $steps = $plan['plan_r01'];
        if (count($steps) < 5 || count($steps) > 8) throw new InvalidArgumentException('El plan R01 debe tener entre cinco y ocho pasos.');
        $requiredEvidence = ['Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario'];
        $combinedActions = '';
        foreach ($steps as $index => $step) {
            if (!is_array($step) || (int)($step['paso'] ?? 0) !== $index + 1) throw new InvalidArgumentException('Los pasos deben estar numerados consecutivamente desde 1.');
            foreach (['accion','cargo_o_canal','pertinencia','confianza','afirmaciones_citadas','es_verificacion','simulado'] as $key) {
                if (!array_key_exists($key, $step)) throw new InvalidArgumentException("Falta el campo {$key}.");
            }
            if (!in_array($step['pertinencia'], ['alta','media','baja'], true)) throw new InvalidArgumentException('Pertinencia inválida.');
            if (!in_array($step['confianza'], $requiredEvidence, true)) throw new InvalidArgumentException('Confianza inválida.');
            if (!is_bool($step['es_verificacion']) || !is_bool($step['simulado'])) throw new InvalidArgumentException('Campos booleanos inválidos.');
            if (!is_array($step['afirmaciones_citadas']) || !$step['afirmaciones_citadas']) throw new InvalidArgumentException('Todo paso debe citar al menos una afirmación.');
            $combinedActions .= ' ' . mb_strtolower((string)$step['accion']);
        }
        $hits = [
            ['registrar','registro','portal'],
            ['categoria','categoría','homolog'],
            ['interlocutor','compras','contrat'],
            ['present','oferta','frp','prfv'],
            ['evalu','cotiz','requisito'],
            ['solicitud','rfq','cotización','cotizacion'],
        ];
        foreach ($hits as $terms) {
            $found = false;
            foreach ($terms as $term) if (str_contains($combinedActions, $term)) { $found = true; break; }
            if (!$found) throw new InvalidArgumentException('El plan no cubre los seis hitos R01.');
        }
        if (($plan['advertencia'] ?? '') !== 'El plan no garantiza una solicitud de cotización.') throw new InvalidArgumentException('Falta la advertencia obligatoria.');
        if (!isset($plan['vacios_que_limitan_el_plan']) || !is_array($plan['vacios_que_limitan_el_plan'])) throw new InvalidArgumentException('Faltan los vacíos.');
        return $plan;
    }

    public function validatePlan(array $plan, int $expedienteId): array
    {
        if (!isset($plan['plan_r01']) || !is_array($plan['plan_r01'])) {
            throw new InvalidArgumentException('El plan no contiene plan_r01.');
        }
        $steps = $plan['plan_r01'];
        if (count($steps) < 5 || count($steps) > 8) {
            throw new InvalidArgumentException('El plan R01 debe tener entre cinco y ocho pasos.');
        }

        $requiredEvidence = ['Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario'];
        $claimIds = [];
        $claimConfidence = [];
        foreach ($this->repo->directory($expedienteId) as $claim) {
            $claimIds[] = (string)$claim['id_afirmacion'];
            $claimIds[] = 'A-' . $claim['id_afirmacion'];
            $claimConfidence[(string)$claim['id_afirmacion']] = (string)$claim['estado_evidencia'];
            $claimConfidence['A-' . $claim['id_afirmacion']] = (string)$claim['estado_evidencia'];
        }
        $cargoIds = [];
        foreach ($this->repo->cargoAuditData($expedienteId) as $cargo) {
            $cargoIds[] = (string)$cargo['id_cargo'];
            $cargoIds[] = 'C-' . $cargo['id_cargo'];
        }

        $combinedActions = '';
        foreach ($steps as $index => $step) {
            if (!is_array($step) || (int)($step['paso'] ?? 0) !== $index + 1) {
                throw new InvalidArgumentException('Los pasos deben estar numerados consecutivamente desde 1.');
            }
            foreach (['accion','cargo_o_canal','pertinencia','confianza','afirmaciones_citadas','es_verificacion','simulado'] as $key) {
                if (!array_key_exists($key, $step)) throw new InvalidArgumentException("Falta el campo {$key} en el paso " . ($index + 1) . '.');
            }
            if (!in_array($step['pertinencia'], ['alta','media','baja'], true)) throw new InvalidArgumentException('Pertinencia inválida.');
            if (!in_array($step['confianza'], $requiredEvidence, true)) throw new InvalidArgumentException('Confianza inválida o el estado no coincide con una afirmación.');
            if (!is_bool($step['es_verificacion']) || !is_bool($step['simulado'])) throw new InvalidArgumentException('Los campos booleanos del plan son inválidos.');
            if (!is_array($step['afirmaciones_citadas']) || !$step['afirmaciones_citadas']) throw new InvalidArgumentException('Todo paso debe citar al menos una afirmación.');
            foreach ($step['afirmaciones_citadas'] as $citation) {
                if (!in_array((string)$citation, $claimIds, true) && !in_array((string)$citation, $cargoIds, true)) {
                    throw new InvalidArgumentException('Una cita no existe en la base de evidencias.');
                }
                if (isset($claimConfidence[(string)$citation]) && $claimConfidence[(string)$citation] !== $step['confianza']) {
                    throw new InvalidArgumentException('La confianza no coincide con el estado de la afirmación citada.');
                }
            }
            $combinedActions .= ' ' . mb_strtolower((string)$step['accion']);
        }

        $sixHits = [
            'registro' => ['registrar','registro','portal'],
            'categoria' => ['categoria','categoría','homolog'],
            'interlocutor' => ['interlocutor','compras','contrat'],
            'presentacion' => ['present','oferta','frp','prfv'],
            'evaluacion' => ['evalu','cotiz','requisito'],
            'solicitud' => ['solicitud','rfq','cotización','cotizacion'],
        ];
        foreach ($sixHits as $terms) {
            $found = false;
            foreach ($terms as $term) if (str_contains($combinedActions, $term)) { $found = true; break; }
            if (!$found) throw new InvalidArgumentException('El plan no cubre los seis hitos R01.');
        }
        if (!isset($plan['vacios_que_limitan_el_plan']) || !is_array($plan['vacios_que_limitan_el_plan'])) throw new InvalidArgumentException('Faltan los vacíos que limitan el plan.');
        if (($plan['advertencia'] ?? '') !== 'El plan no garantiza una solicitud de cotización.') throw new InvalidArgumentException('Falta la advertencia obligatoria.');
        return $plan;
    }
}
