<?php
declare(strict_types=1);

final class PreverixService
{
    public const EVIDENCE = ['Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario'];
    public const VALIDITY = ['Vigente con evidencia','Vigencia pendiente','Histórico'];

    public function __construct(private PreverixRepository $repo) {}

    private function text(array $data, string $key, int $max = 1000): string
    {
        $v = trim((string)($data[$key] ?? ''));
        if (mb_strlen($v) > $max) throw new InvalidArgumentException("El campo {$key} supera el máximo permitido.");
        return $v;
    }

    public function createExpediente(array $d): int
    {
        $out = [];
        foreach (['nombre'=>140,'cliente_objetivo'=>180,'pais'=>100,'sector'=>120] as $key=>$max) {
            $out[$key] = $this->text($d,$key,$max);
            if ($out[$key] === '') throw new InvalidArgumentException('Completa nombre, cliente objetivo, país y sector.');
        }
        foreach (['oferta','relacion_comercial','areas_interes','ruta','objetivo'] as $key) $out[$key] = $this->text($d,$key,3000);
        $out['ruta'] = $out['ruta'] ?: 'R00 → R01';
        return $this->repo->createExpediente($out);
    }

    public function addSource(array $d): int
    {
        $data = [
            'codigo_fuente' => $this->text($d,'codigo_fuente',80),
            'tipo_fuente' => $this->text($d,'tipo_fuente',80) ?: 'Documento público',
            'titulo' => $this->text($d,'titulo',240), 'url' => $this->text($d,'url',1000),
            'autor' => $this->text($d,'autor',180), 'fecha_publicacion' => $this->dateOrNull($d['fecha_publicacion'] ?? ''),
            'fecha_consulta' => $this->text($d,'fecha_consulta',10), 'observaciones' => $this->text($d,'observaciones',2000),
        ];
        if (!$data['titulo'] || !$data['fecha_consulta']) throw new InvalidArgumentException('La fuente requiere título y fecha de consulta.');
        if ($data['url']) {
            $parts = parse_url($data['url']);
            if (!filter_var($data['url'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)($parts['scheme'] ?? '')),['http','https'],true)) throw new InvalidArgumentException('La URL de la fuente debe usar http o https.');
        }
        $this->dateOrNull($data['fecha_consulta'], false);
        return $this->repo->addSource($data);
    }

    private function dateOrNull(string $date, bool $nullable = true): ?string
    {
        $date = trim($date);
        if ($date === '' && $nullable) return null;
        $dt = DateTime::createFromFormat('!Y-m-d',$date);
        if (!$dt || $dt->format('Y-m-d') !== $date) throw new InvalidArgumentException('Usa una fecha válida (AAAA-MM-DD).');
        return $date;
    }

    public function addDirectoryItem(array $d): int
    {
        $type = (string)($d['tipo'] ?? '');
        if (!in_array($type,['empresa','cargo'],true)) throw new InvalidArgumentException('Tipo de registro no válido.');
        $exp = filter_var($d['exp'] ?? null,FILTER_VALIDATE_INT);
        if (!$exp || !$this->repo->expediente((int)$exp)) throw new InvalidArgumentException('Expediente no válido.');
        $data = ['id_expediente'=>(int)$exp,'tipo'=>$type,'nombre'=>$this->text($d,'nombre',200),'nombre_comercial'=>$this->text($d,'nombre_comercial',200),'pais'=>$this->text($d,'pais',100),'sitio_web'=>$this->text($d,'sitio_web',500),'area'=>$this->text($d,'area',160),'detalle'=>$this->text($d,'detalle',3000)];
        if (!$data['nombre']) throw new InvalidArgumentException('Indica el nombre del elemento.');
        if ($data['sitio_web']) {
            $parts = parse_url($data['sitio_web']);
            if (!filter_var($data['sitio_web'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)($parts['scheme'] ?? '')),['http','https'],true)) throw new InvalidArgumentException('La URL debe ser completa y usar http o https.');
        }
        return $this->repo->addDirectoryItem($data);
    }

    public function addClaim(array $d): int
    {
        $entity = (string)($d['entidad'] ?? '');
        $evidence = (string)($d['estado_evidencia'] ?? '');
        $validity = (string)($d['estado_vigencia'] ?? '');
        $sources = array_values(array_filter(array_map('intval',(array)($d['fuentes'] ?? []))));
        if (!$sources) throw new InvalidArgumentException('Toda afirmación debe tener al menos una fuente asociada.');
        if (!in_array($entity,['empresa','cargo'],true) || !in_array($evidence,self::EVIDENCE,true) || !in_array($validity,self::VALIDITY,true)) throw new InvalidArgumentException('Revisa el tipo de entidad y los estados seleccionados.');
        $id = filter_var($d['id_entidad'] ?? null,FILTER_VALIDATE_INT);
        $exp = filter_var($d['exp'] ?? null,FILTER_VALIDATE_INT);
        $content = $this->text($d,'contenido',4000);
        if (!$id || !$exp || !$content) throw new InvalidArgumentException('Selecciona el registro e ingresa la afirmación.');
        if (!$this->repo->itemBelongsToExpediente((int)$exp,$entity,(int)$id)) throw new InvalidArgumentException('El elemento seleccionado no pertenece a este expediente.');
        return $this->repo->addClaim(['id_expediente'=>$exp,'entidad'=>$entity,'id_entidad'=>$id,'contenido'=>$content,'estado_evidencia'=>$evidence,'estado_vigencia'=>$validity,'fecha_dato'=>$this->dateOrNull((string)($d['fecha_dato'] ?? '')),'fuentes'=>$sources,'fragmento_evidencia'=>$this->text($d,'fragmento_evidencia',4000)]);
    }
}
