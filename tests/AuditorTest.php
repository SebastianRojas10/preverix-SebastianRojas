<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AuditorTest extends TestCase
{
    public function test_celda_sin_evidencia_aparece_como_vacia(): void
    {
        $result = armar_resultado_auditoria($this->celdas(), [], []);

        self::assertSame('sin_evidencia', $this->celda($result, 'compras_bienes', 'gerencia')['estado']);
        self::assertNotEmpty($result['vacios']);
    }

    public function test_celda_con_solo_evidencia_sugerida_aparece_como_solo_sugerida(): void
    {
        $result = armar_resultado_auditoria(
            $this->celdas(),
            [$this->cargo(1, 'compras_bienes', 'gerencia')],
            [[
                'cargo_id' => 1,
                'estado_evidencia' => 'sugerido_preverix',
                'vigencia' => 'vigente',
            ]]
        );

        self::assertSame('solo_sugerida', $this->celda($result, 'compras_bienes', 'gerencia')['estado']);
    }

    public function test_celda_con_evidencia_vigente_del_cliente_queda_cubierta(): void
    {
        $result = armar_resultado_auditoria(
            $this->celdas(),
            [$this->cargo(1, 'compras_bienes', 'gerencia')],
            [[
                'cargo_id' => 1,
                'estado_evidencia' => 'confirmado_cliente',
                'vigencia' => 'vigente',
            ]]
        );

        self::assertSame('con_evidencia_cliente', $this->celda($result, 'compras_bienes', 'gerencia')['estado']);
    }

    public function test_todas_las_celdas_cubiertas_muestran_el_mensaje_de_cierre_exactamente(): void
    {
        $cargos = [];
        $afirmaciones = [];
        $id = 1;
        foreach (AUDITOR_FAMILIAS as $familia) {
            foreach (AUDITOR_NIVELES as $nivel) {
                $cargos[] = $this->cargo($id, $familia, $nivel);
                $afirmaciones[] = [
                    'cargo_id' => $id,
                    'estado_evidencia' => 'confirmado_cliente',
                    'vigencia' => 'vigente',
                ];
                $id++;
            }
        }

        $result = armar_resultado_auditoria($this->celdas(), $cargos, $afirmaciones);

        self::assertSame([], $result['vacios']);
        self::assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
            $result['mensaje_cierre']
        );
    }

    public function test_celda_no_aplica_se_conserva_como_no_aplica(): void
    {
        $celdas = $this->celdas();
        $celdas[0]['aplica'] = 0;
        $result = armar_resultado_auditoria($celdas, [], []);

        self::assertSame('no_aplica', $this->celda($result, 'compras_bienes', 'gerencia')['estado']);
    }

    public function test_celda_con_evidencia_de_tercero_queda_como_parcial(): void
    {
        $result = armar_resultado_auditoria(
            $this->celdas(),
            [$this->cargo(1, 'compras_bienes', 'gerencia')],
            [[
                'cargo_id' => 1,
                'estado_evidencia' => 'reportado_tercero',
                'vigencia' => 'vigente',
            ]]
        );

        self::assertSame('evidencia_parcial', $this->celda($result, 'compras_bienes', 'gerencia')['estado']);
    }

    private function celdas(): array
    {
        $cells = [];
        foreach (AUDITOR_FAMILIAS as $familia) {
            foreach (AUDITOR_NIVELES as $nivel) {
                $cells[] = [
                    'familia' => $familia,
                    'nivel' => $nivel,
                    'aplica' => 1,
                    'consulta_es' => null,
                    'consulta_en' => null,
                ];
            }
        }

        return $cells;
    }

    private function cargo(int $id, string $familia, string $nivel): array
    {
        return [
            'id' => $id,
            'codigo' => 'DEMO-C' . $id,
            'titulo_original' => 'Cargo de prueba',
            'familia' => $familia,
            'nivel' => $nivel,
            'es_simulado' => 1,
        ];
    }

    private function celda(array $result, string $familia, string $nivel): array
    {
        foreach ($result['celdas'] as $cell) {
            if ($cell['familia'] === $familia && $cell['nivel'] === $nivel) {
                return $cell;
            }
        }

        self::fail('No se encontró la celda solicitada.');
    }
}
