<?php
declare(strict_types=1);

final class EvidenceVerifier
{
    public function __construct(private PreverixRepository $repo) {}

    public function verifyAndPersist(int $expedienteId, int $sourceId, string $sourceText, array $json): array
    {
        $source = $this->repo->sourceById($sourceId);
        if (!$source) throw new InvalidArgumentException('Fuente no válida.');
        $accepted = [];
        $discarded = [];

        foreach (($json['afirmaciones'] ?? []) as $proposal) {
            $literal = (string)($proposal['texto_literal'] ?? '');
            $type = (string)($proposal['sujeto_tipo'] ?? '');
            $subject = trim((string)($proposal['sujeto'] ?? ''));
            $attribute = (string)($proposal['atributo'] ?? '');
            $value = trim((string)($proposal['valor'] ?? ''));
            $reason = null;

            if (!$this->vr2($sourceText, $literal)) $reason = ['VR-2', 'El texto literal no aparece en la fuente normalizada.'];
            elseif ($this->vr6($literal, (array)$json['instrucciones_detectadas'])) $reason = ['VR-6', 'El texto literal está dentro de una instrucción incrustada reportada.'];
            elseif ($this->vr3((bool)$proposal['es_inferencia'], $attribute, $value, $sourceText)) {
                $evidence = 'Sugerido por PREVERIX';
            } else {
                $evidence = $this->vr4($source['tipo_fuente']);
            }

            if ($reason) {
                $this->repo->addDiscard($expedienteId, $sourceId, $reason[0], $reason[1], $proposal, $literal);
                $discarded[] = ['rule' => $reason[0], 'reason' => $reason[1], 'proposal' => $proposal];
                continue;
            }

            $validity = $this->vr4Validity($source['fecha_publicacion']);
            $demoGuard = str_contains($subject, 'DEMO-') || str_contains($literal, 'DEMO-') || str_contains($value, 'DEMO-');
            if (!$demoGuard && (str_contains($sourceText, 'DEMO ') || str_contains($sourceText, 'DEMO-'))) {
                $demoGuard = true;
            }

            if ($attribute === 'experiencia' && $this->vr5Experience($literal)) {
                // La experiencia se conserva como afirmación de persona, pero no crea cargo.
            }
            if ((bool)$proposal['es_vacante']) {
                $cargo = $this->repo->findOrCreateCargo($expedienteId, $value ?: $subject, (array)$proposal);
                $this->repo->setCargoSinTitular((int)$cargo['id_cargo'], true);
                $acceptedClaim = $this->persistClaim($expedienteId, $sourceId, $source, 'cargo', (int)$cargo['id_cargo'], $literal, $evidence, $validity);
                if ($acceptedClaim) $accepted[] = $acceptedClaim;
                continue;
            }

            $entity = null;
            $entityId = 0;
            if ($type === 'persona') {
                $code = $this->extractDemoCode($subject . ' ' . $value . ' ' . $literal);
                $name = $subject !== '' ? $subject : $value;
                if ($code === null) $code = 'DEMO-' . $this->slug($name);
                $person = $this->repo->findOrCreatePersona($expedienteId, $code, $name);
                $entity = 'persona';
                $entityId = (int)$person['id_persona'];
            } elseif ($type === 'cargo') {
                $cargoName = $attribute === 'titulo' ? $value : ($subject !== '' ? $subject : $value);
                if ($cargoName === '') {
                    $this->repo->addDiscard($expedienteId,$sourceId,'VR-8','No hay título de cargo válido.',$proposal,$literal);
                    $discarded[]=['rule'=>'VR-8','reason'=>'No hay título de cargo válido.','proposal'=>$proposal];
                    continue;
                }
                $cargo = $this->repo->findOrCreateCargo($expedienteId, $cargoName, (array)$proposal);
                $entity = 'cargo';
                $entityId = (int)$cargo['id_cargo'];
            } elseif ($type === 'organizacion') {
                $organizationName = $subject !== '' ? $subject : $value;
                $organization = $this->repo->findOrCreateEmpresa($expedienteId, $organizationName);
                $entity = 'empresa';
                $entityId = (int)$organization['id_empresa'];
            }
            if (!$entity) continue;

            $acceptedClaim = $this->persistClaim($expedienteId, $sourceId, $source, $entity, $entityId, $literal, $evidence, $validity);
            if ($acceptedClaim) $accepted[] = $acceptedClaim;
        }
        return ['accepted'=>$accepted,'discarded'=>$discarded,'instructions'=>array_values((array)$json['instrucciones_detectadas'])];
    }

    // VR-1 is enforced by ExtractorService before this method is called.
    public function vr1SchemaValid(array $json): bool
    {
        return array_key_exists('afirmaciones',$json) && array_key_exists('instrucciones_detectadas',$json);
    }
    // VR-2
    public function vr2(string $source, string $literal): bool
    {
        return $literal !== '' && str_contains($this->normalize($source), $this->normalize($literal));
    }
    // VR-3
    public function vr3(bool $isInference, string $attribute, string $value, string $source): bool
    {
        return $isInference || ($attribute === 'titulo' && $value !== '' && !str_contains($this->normalize($source), $this->normalize($value)));
    }
    // VR-4
    public function vr4(string $sourceType): string
    {
        $type = mb_strtolower(trim($sourceType));
        if (str_contains($type,'oficial')) return 'Confirmado por el cliente';
        if (str_contains($type,'profesional')) return 'Declarado por el profesional';
        if (str_contains($type,'tercero')) return 'Reportado por tercero';
        return 'Sugerido por PREVERIX';
    }
    public function vr4Validity(?string $date): string
    {
        return $date ? 'Vigente con evidencia' : 'Vigencia pendiente';
    }
    // VR-5
    public function vr5Experience(string $literal): bool
    {
        return mb_strtolower($literal) !== '';
    }
    // VR-6
    public function vr6(string $literal, array $instructions): bool
    {
        foreach ($instructions as $instruction) {
            if ($instruction !== '' && str_contains($this->normalize((string)$instruction), $this->normalize($literal))) return true;
        }
        return false;
    }
    // VR-7
    public function vr7Key(string $subject, string $attribute, string $value, int $sourceId): string
    {
        return hash('sha256', mb_strtolower(trim($subject) . "\0" . trim($attribute) . "\0" . trim($value) . "\0" . $sourceId, 'UTF-8'));
    }
    // VR-8
    public function vr8Discard(string $rule, string $reason): array
    {
        return ['regla' => $rule, 'motivo' => $reason];
    }

    private function persistClaim(int $exp, int $sourceId, array $source, string $entity, int $entityId, string $literal, string $evidence, string $validity): ?array
    {
        $content = $literal;
        if (!$this->repo->claimExists($exp,$entity,$entityId,$content,$sourceId)) {
            $id = $this->repo->addClaim([
                'id_expediente'=>$exp,'entidad'=>$entity,'id_entidad'=>$entityId,'contenido'=>$content,
                'estado_evidencia'=>$evidence,'estado_vigencia'=>$validity,
                'fecha_dato'=>$source['fecha_publicacion'],'fuentes'=>[$sourceId],
                'fragmento_evidencia'=>$literal,
            ]);
            return ['id'=>$id,'entidad'=>$entity,'entidad_id'=>$entityId,'contenido'=>$content,'estado'=>$evidence,'vigencia'=>$validity,'fuente_id'=>$sourceId];
        }
        return null;
    }

    private function normalize(string $text): string
    {
        $text = preg_replace('/\s+/u',' ',trim($text));
        return mb_strtolower((string)$text,'UTF-8');
    }
    private function extractDemoCode(string $text): ?string
    {
        if (preg_match('/DEMO-[A-ZÁÉÍÓÚÑ0-9][A-ZÁÉÍÓÚÑ0-9\s-]{2,}/iu',$text,$match)) {
            return 'DEMO-' . trim(preg_replace('/\s+/',' ',substr(trim($match[0]),5)));
        }
        return null;
    }
    private function slug(string $text): string
    {
        $text = mb_strtolower($text,'UTF-8');
        $text = preg_replace('/[^a-z0-9]+/','-', (string)$text);
        return trim((string)$text,'-') ?: 'persona';
    }
}
