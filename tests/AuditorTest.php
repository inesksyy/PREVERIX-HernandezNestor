<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/Services/AuditService.php';

final class AuditorTest extends TestCase
{
    private AuditService $audit;
    protected function setUp(): void
    {
        $reflection = new ReflectionClass(AuditService::class);
        $this->audit = $reflection->newInstanceWithoutConstructor();
    }
    public function testCeldaSinEvidencia(): void
    {
        $this->assertSame('Sin evidencia',$this->audit->cellState([]));
    }
    public function testCeldaSoloSugerida(): void
    {
        $claims = [['estado_evidencia'=>'Sugerido por PREVERIX','estado_vigencia'=>'Vigencia pendiente']];
        $this->assertSame('Solo sugerida',$this->audit->cellState($claims));
    }
    public function testCeldaEvidenciaParcial(): void
    {
        $claims = [['estado_evidencia'=>'Declarado por el profesional','estado_vigencia'=>'Vigente con evidencia']];
        $this->assertSame('Evidencia parcial',$this->audit->cellState($claims));
    }
    public function testCeldaConEvidenciaDelCliente(): void
    {
        $claims = [['estado_evidencia'=>'Confirmado por el cliente','estado_vigencia'=>'Vigente con evidencia']];
        $this->assertSame('Con evidencia del cliente',$this->audit->cellState($claims));
    }
}
