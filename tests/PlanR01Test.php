<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/Repositories/PreverixRepository.php';
require_once __DIR__ . '/../app/Services/StrategistService.php';

final class PlanR01Test extends TestCase
{
    private StrategistService $strategist;
    protected function setUp(): void
    {
        $reflection = new ReflectionClass(StrategistService::class);
        $this->strategist = $reflection->newInstanceWithoutConstructor();
    }
    private function validPlan(): array
    {
        $actions = [
            [1,'Registrar el proveedor en el portal oficial','portal','alta','Reportado por tercero'],
            [2,'Clasificar el producto por categoría FRP','C-1','alta','Reportado por tercero'],
            [3,'Verificar el interlocutor de compras','C-2','media','Sugerido por PREVERIX'],
            [4,'Preparar presentación de oferta FRP','C-3','media','Sugerido por PREVERIX'],
            [5,'Solicitar evaluación y requisitos de cotización','C-4','baja','Sugerido por PREVERIX'],
        ];
        $plan = [];
        foreach ($actions as [$paso,$accion,$cargo,$pertinencia,$confianza]) {
            $plan[] = ['paso'=>$paso,'accion'=>$accion,'cargo_o_canal'=>$cargo,'pertinencia'=>$pertinencia,'confianza'=>$confianza,'afirmaciones_citadas'=>['A-1'],'es_verificacion'=>$confianza==='Sugerido por PREVERIX','simulado'=>true];
        }
        return ['plan_r01'=>$plan,'vacios_que_limitan_el_plan'=>['Contratos · Sin evidencia'],'advertencia'=>'El plan no garantiza una solicitud de cotización.'];
    }
    public function testPlanValidoAceptado(): void
    {
        $this->assertArrayHasKey('plan_r01',$this->strategist->validatePlanStructure($this->validPlan()));
    }
    public function testPlanSinCitaEsRechazado(): void
    {
        $plan = $this->validPlan();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = [];
        $this->expectException(InvalidArgumentException::class);
        $this->strategist->validatePlanStructure($plan);
    }
    public function testPlanQueMezclaPertinenciaYConfianzaEsRechazado(): void
    {
        $plan = $this->validPlan();
        $plan['plan_r01'][0]['confianza'] = 'alta';
        $this->expectException(InvalidArgumentException::class);
        $this->strategist->validatePlanStructure($plan);
    }
}
