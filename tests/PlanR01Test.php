<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PlanR01Test extends TestCase
{
    public function test_plan_valido_es_aceptado_con_datos_fijos(): void
    {
        $result = $this->validar($this->plan());

        self::assertTrue($result['ok'], implode("\n", $result['errores']));
        self::assertSame([], $result['errores']);
    }

    public function test_plan_con_un_paso_sin_cita_es_rechazado(): void
    {
        $plan = $this->plan();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = [];

        $result = $this->validar($plan);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('afirmaciones_citadas no puede estar vacía', implode(' ', $result['errores']));
    }

    public function test_plan_que_usa_estado_de_evidencia_como_pertinencia_es_rechazado(): void
    {
        $plan = $this->plan();
        $plan['plan_r01'][0]['pertinencia'] = 'confirmado_cliente';

        $result = $this->validar($plan);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('pertinencia no puede contener un estado de evidencia', implode(' ', $result['errores']));
    }

    public function test_confianza_debe_coincidir_con_la_primera_cita(): void
    {
        $plan = $this->plan();
        $plan['plan_r01'][0]['confianza'] = 'reportado_tercero';

        $result = $this->validar($plan);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('confianza debe coincidir con el estado', implode(' ', $result['errores']));
    }

    public function test_af_inexistente_es_rechazada(): void
    {
        $plan = $this->plan();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = ['AF-999'];

        $result = $this->validar($plan);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('AF-999 no existe o no es actual', implode(' ', $result['errores']));
    }

    public function test_correo_en_el_texto_del_plan_es_rechazado(): void
    {
        $plan = $this->plan();
        $plan['plan_r01'][0]['accion'] = 'Escribir a compras@example.com';

        $result = $this->validar($plan);

        self::assertFalse($result['ok']);
        self::assertStringContainsString('correo electrónico', implode(' ', $result['errores']));
    }

    private function validar(array $plan): array
    {
        return validar_plan_con_datos(
            json_encode($plan, JSON_THROW_ON_ERROR),
            [[
                'codigo' => 'AF-1',
                'estado_evidencia' => 'confirmado_cliente',
                'vigencia' => 'vigente',
                'es_historico' => 0,
            ]],
            []
        );
    }

    private function plan(): array
    {
        $steps = [];
        foreach (PLAN_R01_HITOS as $index => $milestone) {
            $steps[] = [
                'paso' => $index + 1,
                'hito' => $milestone,
                'accion' => 'Verificar el procedimiento oficial correspondiente.',
                'cargo_o_canal' => 'Registro para Proveedores',
                'pertinencia' => 'alta',
                'confianza' => 'confirmado_cliente',
                'afirmaciones_citadas' => ['AF-1'],
                'es_verificacion' => false,
                'simulado' => false,
            ];
        }

        return [
            'plan_r01' => $steps,
            'vacios_que_limitan_el_plan' => [],
            'advertencia' => PLAN_R01_ADVERTENCIA,
        ];
    }
}
