<?php
declare(strict_types=1);

final class PreverixRepository
{
    public function __construct(private PDO $db) {}

    public function allExpedientes(): array
    {
        return $this->db->query('SELECT * FROM expediente ORDER BY fecha_creacion DESC')->fetchAll();
    }

    public function searchExpedientes(array $filters): array
    {
        $conditions = [];
        $params = [];
        $search = trim((string)($filters['q'] ?? ''));

        if ($search !== '') {
            $conditions[] = "(nombre LIKE ? OR cliente_objetivo LIKE ? OR pais LIKE ? OR sector LIKE ? OR COALESCE(oferta, '') LIKE ? OR COALESCE(areas_interes, '') LIKE ? OR COALESCE(objetivo, '') LIKE ?)";
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term, $term, $term, $term);
        }

        foreach (['pais', 'sector', 'ruta'] as $field) {
            $value = trim((string)($filters[$field] ?? ''));
            if ($value !== '') {
                $conditions[] = "{$field} = ?";
                $params[] = $value;
            }
        }

        $sql = 'SELECT * FROM expediente';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY fecha_creacion DESC, id_expediente DESC';

        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function expediente(int $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM expediente WHERE id_expediente = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public function createExpediente(array $data): int
    {
        $q = $this->db->prepare('INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $q->execute([$data['nombre'], $data['cliente_objetivo'], $data['pais'], $data['sector'], $data['oferta'], $data['relacion_comercial'], $data['areas_interes'], $data['ruta'], $data['objetivo']]);
        return (int)$this->db->lastInsertId();
    }

    public function sources(): array
    {
        return $this->db->query('SELECT * FROM fuente ORDER BY id_fuente DESC')->fetchAll();
    }

    public function addSource(array $d): int
    {
        $q = $this->db->prepare('INSERT INTO fuente (codigo_fuente,tipo_fuente,titulo,url,autor,fecha_dato,fecha_publicacion,fecha_consulta,observaciones) VALUES (?,?,?,?,?,?,?,?,?)');
        $q->execute([$d['codigo_fuente'] ?: null,$d['tipo_fuente'],$d['titulo'],$d['url'] ?: null,$d['autor'] ?: null,$d['fecha_publicacion'] ?: null,$d['fecha_publicacion'] ?: null,$d['fecha_consulta'],$d['observaciones'] ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function addDirectoryItem(array $d): int
    {
        $this->db->beginTransaction();
        try {
        if ($d['tipo'] === 'empresa') {
            $q = $this->db->prepare('INSERT INTO empresa (razon_social,nombre_comercial,pais,sitio_web,descripcion) VALUES (?,?,?,?,?)');
            $q->execute([$d['nombre'], $d['nombre_comercial'] ?: null, $d['pais'] ?: null, $d['sitio_web'] ?: null, $d['detalle'] ?: null]);
        } else {
            $q = $this->db->prepare('INSERT INTO cargo (nombre_cargo,area,funciones) VALUES (?,?,?)');
            $q->execute([$d['nombre'], $d['area'] ?: null, $d['detalle'] ?: null]);
        }
        $id = (int)$this->db->lastInsertId();
        $q = $this->db->prepare('INSERT INTO expediente_elemento (id_expediente,entidad_relacionada,id_entidad) VALUES (?,?,?)');
        $q->execute([(int)$d['id_expediente'], $d['tipo'], $id]);
        $this->db->commit();
        return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function addClaim(array $d): int
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('INSERT INTO afirmacion (id_expediente,entidad_relacionada,id_entidad,contenido,estado_evidencia,estado_vigencia,fecha_dato) VALUES (?,?,?,?,?,?,?)');
            $q->execute([$d['id_expediente'],$d['entidad'],$d['id_entidad'],$d['contenido'],$d['estado_evidencia'],$d['estado_vigencia'],$d['fecha_dato'] ?: null]);
            $claimId = (int)$this->db->lastInsertId();
            $q = $this->db->prepare('INSERT INTO afirmacion_fuente (id_afirmacion,id_fuente,fragmento_evidencia) VALUES (?,?,?)');
            foreach ($d['fuentes'] as $sourceId) $q->execute([$claimId, (int)$sourceId, $d['fragmento_evidencia'] ?: null]);
            $q = $this->db->prepare("INSERT INTO auditoria (modulo,operacion,descripcion) VALUES ('evidencias','crear',?)");
            $q->execute(['Afirmación ' . $claimId . ' registrada para el expediente ' . $d['id_expediente']]);
            $this->db->commit();
            return $claimId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function directory(int $expedienteId): array
    {
        $sql = "SELECT a.*, af.fragmento_evidencia, f.id_fuente, f.titulo AS fuente_titulo, f.url, f.fecha_consulta,
                CASE (CONVERT(a.entidad_relacionada USING utf8mb4) COLLATE utf8mb4_unicode_ci)
                WHEN _utf8mb4'empresa' COLLATE utf8mb4_unicode_ci THEN CONVERT((SELECT COALESCE(nombre_comercial,razon_social) FROM empresa WHERE id_empresa=a.id_entidad) USING utf8mb4) COLLATE utf8mb4_unicode_ci
                WHEN _utf8mb4'cargo' COLLATE utf8mb4_unicode_ci THEN CONVERT((SELECT nombre_cargo FROM cargo WHERE id_cargo=a.id_entidad) USING utf8mb4) COLLATE utf8mb4_unicode_ci
                WHEN _utf8mb4'sede' COLLATE utf8mb4_unicode_ci THEN CONVERT((SELECT nombre FROM sede WHERE id_sede=a.id_entidad) USING utf8mb4) COLLATE utf8mb4_unicode_ci
                WHEN _utf8mb4'persona' COLLATE utf8mb4_unicode_ci THEN CONVERT((SELECT CONCAT(nombre,' (',codigo_demo,')') FROM persona WHERE id_persona=a.id_entidad) USING utf8mb4) COLLATE utf8mb4_unicode_ci
                WHEN _utf8mb4'vinculo_laboral' COLLATE utf8mb4_unicode_ci THEN CONVERT(CONCAT(_utf8mb4'Vínculo laboral #',a.id_entidad) USING utf8mb4) COLLATE utf8mb4_unicode_ci END AS entidad_nombre
                FROM afirmacion a JOIN afirmacion_fuente af ON af.id_afirmacion=a.id_afirmacion JOIN fuente f ON f.id_fuente=af.id_fuente
                WHERE a.id_expediente=? ORDER BY a.fecha_registro DESC";
        $q = $this->db->prepare($sql);
        $q->execute([$expedienteId]);
        return $q->fetchAll();
    }

    public function items(int $expedienteId): array
    {
        $q = $this->db->prepare("SELECT ee.entidad_relacionada,ee.id_entidad,CASE ee.entidad_relacionada WHEN 'empresa' THEN (SELECT COALESCE(nombre_comercial,razon_social) FROM empresa WHERE id_empresa=ee.id_entidad) WHEN 'cargo' THEN (SELECT nombre_cargo FROM cargo WHERE id_cargo=ee.id_entidad) END nombre FROM expediente_elemento ee WHERE ee.id_expediente=? ORDER BY ee.entidad_relacionada,nombre");
        $q->execute([$expedienteId]);
        return $q->fetchAll();
    }

    public function itemBelongsToExpediente(int $expedienteId, string $entity, int $entityId): bool
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM expediente_elemento WHERE id_expediente=? AND entidad_relacionada=? AND id_entidad=?');
        $q->execute([$expedienteId,$entity,$entityId]);
        return (int)$q->fetchColumn() === 1;
    }

    public function sourceById(int $sourceId): ?array
    {
        $q = $this->db->prepare('SELECT * FROM fuente WHERE id_fuente=?');
        $q->execute([$sourceId]);
        return $q->fetch() ?: null;
    }

    public function findOrCreateCargo(int $expedienteId, string $name, array $proposal): array
    {
        $q = $this->db->prepare('SELECT c.* FROM cargo c JOIN expediente_elemento ee ON ee.entidad_relacionada="cargo" AND ee.id_entidad=c.id_cargo WHERE ee.id_expediente=? AND c.nombre_cargo=?');
        $q->execute([$expedienteId,$name]);
        $cargo = $q->fetch();
        if (!$cargo) {
            $this->db->beginTransaction();
            try {
                $q = $this->db->prepare('INSERT INTO cargo (nombre_cargo,titulo_traduccion,idioma,familia,nivel,sin_titular,area,funciones) VALUES (?,?,?,?,?,?,?,?)');
                $q->execute([
                    $name,
                    $proposal['traduccion_es'] ?: null,
                    $proposal['idioma'] ?? 'es',
                    $proposal['atributo'] === 'familia' ? $proposal['valor'] : null,
                    $proposal['atributo'] === 'nivel' ? $proposal['valor'] : null,
                    (bool)($proposal['es_vacante'] ?? false) ? 1 : 0,
                    null,
                    $proposal['atributo'] === 'funcion' ? $proposal['valor'] : null,
                ]);
                $id = (int)$this->db->lastInsertId();
                $q = $this->db->prepare('INSERT INTO expediente_elemento (id_expediente,entidad_relacionada,id_entidad) VALUES (?, "cargo", ?)');
                $q->execute([$expedienteId,$id]);
                $this->db->commit();
                return ['id_cargo'=>$id,'nombre_cargo'=>$name];
            } catch (Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        }
        if ($proposal['atributo'] === 'funcion' && trim((string)$proposal['valor']) !== '') {
            $q = $this->db->prepare('UPDATE cargo SET funciones = CASE WHEN funciones IS NULL OR funciones="" THEN ? ELSE CONCAT(funciones, "; ", ?) END WHERE id_cargo=?');
            $q->execute([$proposal['valor'],$proposal['valor'],(int)$cargo['id_cargo']]);
        }
        return $cargo;
    }

    public function setCargoSinTitular(int $cargoId, bool $sinTitular): void
    {
        $q = $this->db->prepare('UPDATE cargo SET sin_titular=? WHERE id_cargo=?');
        $q->execute([$sinTitular ? 1 : 0,$cargoId]);
    }

    public function findOrCreateEmpresa(int $expedienteId, string $name): array
    {
        $q = $this->db->prepare('SELECT e.* FROM empresa e JOIN expediente_elemento ee ON ee.entidad_relacionada="empresa" AND ee.id_entidad=e.id_empresa WHERE ee.id_expediente=? AND (e.razon_social=? OR e.nombre_comercial=?)');
        $q->execute([$expedienteId,$name,$name]);
        $empresa = $q->fetch();
        if ($empresa) return $empresa;
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('INSERT INTO empresa (razon_social,nombre_comercial,pais) VALUES (?,?,?)');
            $q->execute([$name,$name,'Perú']);
            $id = (int)$this->db->lastInsertId();
            $q = $this->db->prepare('INSERT INTO expediente_elemento (id_expediente,entidad_relacionada,id_entidad) VALUES (?, "empresa", ?)');
            $q->execute([$expedienteId,$id]);
            $this->db->commit();
            return ['id_empresa'=>$id,'razon_social'=>$name];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findOrCreatePersona(int $expedienteId, string $code, string $name): array
    {
        $q = $this->db->prepare('SELECT * FROM persona WHERE codigo_demo=?');
        $q->execute([$code]);
        $persona = $q->fetch();
        if (!$persona) {
            $q = $this->db->prepare('INSERT INTO persona (codigo_demo,nombre,tipo_registro) VALUES (?,?, "DEMO")');
            $q->execute([$code,$name]);
            $id = (int)$this->db->lastInsertId();
            $persona = ['id_persona'=>$id,'codigo_demo'=>$code,'nombre'=>$name];
        }
        return $persona;
    }

    public function claimExists(int $expedienteId, string $entity, int $entityId, string $content, int $sourceId): bool
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM afirmacion a JOIN afirmacion_fuente af ON af.id_afirmacion=a.id_afirmacion WHERE a.id_expediente=? AND a.entidad_relacionada=? AND a.id_entidad=? AND a.contenido=? AND af.id_fuente=?');
        $q->execute([$expedienteId,$entity,$entityId,$content,$sourceId]);
        return (int)$q->fetchColumn() > 0;
    }

    public function addDiscard(int $expedienteId, int $sourceId, string $rule, string $reason, array $proposal, string $literal): int
    {
        $q = $this->db->prepare('INSERT INTO descarte_afirmacion (id_expediente,id_fuente,regla,motivo,afirmacion_propuesta,texto_literal) VALUES (?,?,?,?,?,?)');
        $q->execute([$expedienteId,$sourceId,$rule,$reason,json_encode($proposal,JSON_UNESCAPED_UNICODE),$literal ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function discards(int $expedienteId): array
    {
        $q = $this->db->prepare('SELECT d.*, f.titulo AS fuente_titulo FROM descarte_afirmacion d JOIN fuente f ON f.id_fuente=d.id_fuente WHERE d.id_expediente=? ORDER BY d.fecha_registro DESC');
        $q->execute([$expedienteId]);
        return $q->fetchAll();
    }

    public function cargoAuditData(int $expedienteId): array
    {
        $q = $this->db->prepare('SELECT c.* FROM cargo c JOIN expediente_elemento ee ON ee.entidad_relacionada="cargo" AND ee.id_entidad=c.id_cargo WHERE ee.id_expediente=?');
        $q->execute([$expedienteId]);
        return $q->fetchAll();
    }

    public function actions(int $expedienteId): array
    {
        $q = $this->db->prepare('SELECT * FROM accion WHERE id_expediente=? ORDER BY paso');
        $q->execute([$expedienteId]);
        return $q->fetchAll();
    }

    public function replaceAcceptedPlan(int $expedienteId, array $plan): void
    {
        $this->db->beginTransaction();
        try {
            $delete = $this->db->prepare('DELETE FROM accion WHERE id_expediente=?');
            $delete->execute([$expedienteId]);
            $insert = $this->db->prepare('INSERT INTO accion (id_expediente,paso,accion,cargo_o_canal,pertinencia,confianza,afirmaciones_citadas,es_verificacion,simulado,estado) VALUES (?,?,?,?,?,?,?,?,?, "pendiente")');
            foreach ($plan as $step) {
                $insert->execute([
                    $expedienteId,
                    (int)$step['paso'],
                    $step['accion'],
                    $step['cargo_o_canal'],
                    $step['pertinencia'],
                    $step['confianza'],
                    json_encode($step['afirmaciones_citadas'], JSON_UNESCAPED_UNICODE),
                    $step['es_verificacion'] ? 1 : 0,
                    $step['simulado'] ? 1 : 0,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function addInforme(?int $expedienteId, string $summary): int
    {
        $q = $this->db->prepare('INSERT INTO informe (id_expediente,resumen) VALUES (?,?)');
        $q->execute([$expedienteId,$summary]);
        return (int)$this->db->lastInsertId();
    }

    public function informes(): array
    {
        return $this->db->query('SELECT * FROM informe ORDER BY fecha_creacion DESC')->fetchAll();
    }
}
