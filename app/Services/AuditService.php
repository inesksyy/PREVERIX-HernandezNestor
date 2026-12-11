<?php
declare(strict_types=1);

final class AuditService
{
    public const CLOSING_PHRASE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

    public function __construct(private PreverixRepository $repo) {}

    public function audit(int $expedienteId): array
    {
        $families = ['Compras de bienes', 'Contratos', 'Materiales y almacenes'];
        $levels = ['Gerencia', 'Jefatura / Superintendencia', 'Profesional'];
        $claims = $this->repo->directory($expedienteId);
        $cargos = $this->repo->cargoAuditData($expedienteId);
        $cells = [];
        $vacancies = [];

        foreach ($families as $family) {
            foreach ($levels as $level) {
                $matchingCargos = array_values(array_filter($cargos, function(array $cargo) use ($family, $level): bool {
                    $haystack = mb_strtolower(($cargo['familia'] ?? '') . ' ' . ($cargo['area'] ?? '') . ' ' . ($cargo['nombre_cargo'] ?? '') . ' ' . ($cargo['nivel'] ?? ''));
                    $familyMatch = str_contains($haystack, mb_strtolower($family))
                        || ($family === 'Compras de bienes' && (str_contains($haystack,'compra') || str_contains($haystack,'abastecimiento')))
                        || ($family === 'Contratos' && str_contains($haystack,'contrat'))
                        || ($family === 'Materiales y almacenes' && (str_contains($haystack,'material') || str_contains($haystack,'almacen')));
                    $levelMatch = $level === 'Profesional'
                        || str_contains($haystack, mb_strtolower($level))
                        || ($level === 'Gerencia' && str_contains($haystack,'gerente'))
                        || ($level === 'Jefatura / Superintendencia' && (str_contains($haystack,'superintend') || str_contains($haystack,'jefatura')));
                    return $familyMatch && $levelMatch;
                }));

                $claimRows = [];
                foreach ($matchingCargos as $cargo) {
                    foreach ($claims as $claim) {
                        if ($claim['entidad_relacionada'] === 'cargo' && (int)$claim['id_entidad'] === (int)$cargo['id_cargo']) {
                            $claimRows[] = $claim;
                        }
                    }
                }

                $state = $this->cellState($claimRows);
                $corrective = $this->correctiveTask($family, $level);
                $cell = [
                    'celda' => $family . ' · ' . $level,
                    'familia' => $family,
                    'nivel' => $level,
                    'estado' => $state,
                    'motivo' => $this->stateReason($state),
                    'tarea_correctiva' => $corrective,
                    'cargos' => count($matchingCargos),
                    'afirmaciones' => count($claimRows),
                    'consulta_d0' => $this->d0Query($family, $level),
                ];
                $cells[] = $cell;
                if (in_array($state, ['Sin evidencia','Solo sugerida','Evidencia parcial'], true)) {
                    $vacancies[] = [
                        'celda' => $cell['celda'],
                        'estado' => $state,
                        'motivo' => $cell['motivo'],
                        'tarea_correctiva' => $corrective,
                        'consulta_d0' => $cell['consulta_d0'],
                    ];
                }
            }
        }

        $result = [
            'expediente_id' => $expedienteId,
            'celdas' => $cells,
            'vacios' => $vacancies,
        ];
        if (!$vacancies) $result['frase_cierre'] = self::CLOSING_PHRASE . '.';
        return $result;
    }

    public function cellState(array $claims): string
    {
        if (!$claims) return 'Sin evidencia';
        $hasClient = false;
        foreach ($claims as $claim) {
            $evidence = (string)$claim['estado_evidencia'];
            $validity = mb_strtolower((string)$claim['estado_vigencia']);
            if (in_array($evidence,['Confirmado por el cliente','Corroborado por fuentes independientes'],true) && str_contains($validity,'vigente')) $hasClient = true;
        }
        if ($hasClient) return 'Con evidencia del cliente';
        $weak = true;
        foreach ($claims as $claim) {
            $evidence = (string)$claim['estado_evidencia'];
            if (!in_array($evidence,['Sugerido por PREVERIX','Pendiente o en conflicto'],true)) $weak = false;
        }
        if ($weak) return 'Solo sugerida';
        return 'Evidencia parcial';
    }

    private function stateReason(string $state): string
    {
        return match ($state) {
            'Sin evidencia' => 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.',
            'Solo sugerida' => 'Todas las afirmaciones están sugeridas o en conflicto.',
            'Evidencia parcial' => 'Hay evidencia de tercero o del profesional, pero ninguna confirmada por el cliente.',
            'Con evidencia del cliente' => 'Hay al menos una afirmación confirmada o corroborada con vigencia vigente.',
            default => 'La celda está marcada como no aplicable.',
        };
    }

    private function correctiveTask(string $family, string $level): string
    {
        $area = mb_strtolower($family);
        return "Buscar en el portal de proveedores el {$level} de {$area} y verificar su función, sede y canal oficial.";
    }

    private function d0Query(string $family, string $level): string
    {
        $queries = [
            'Compras de bienes' => '«Minera Las Bambas» comprador abastecimiento',
            'Contratos' => '«Minera Las Bambas» jefatura contratos',
            'Materiales y almacenes' => '«Minera Las Bambas» especialista materiales almacenes',
        ];
        return ($queries[$family] ?? '«Minera Las Bambas» ' . $family) . ' · ' . $level;
    }
}
