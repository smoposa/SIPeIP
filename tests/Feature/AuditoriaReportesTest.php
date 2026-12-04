<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Entidad;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AuditoriaReportesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function usuario(array $acciones = ['ver']): User
    {
        $rol = Rol::factory()->create();
        foreach ($acciones as $accion) {
            $permiso = Permiso::firstOrCreate(
                ['modulo' => 'auditoria', 'accion' => $accion],
                ['nombre' => 'Auditoría '.$accion]
            );
            $rol->permisos()->syncWithoutDetaching([$permiso->id]);
        }

        return User::factory()->create(['rol_id' => $rol->id]);
    }

    private function registro(User $usuario, string $modulo = 'planes', int $id = 1, string $descripcion = 'Cambio de prueba'): Auditoria
    {
        return app(AuditoriaService::class)->registrar(
            modulo: $modulo,
            accion: 'editar',
            descripcion: $descripcion,
            usuario: $usuario,
            entidadId: $usuario->entidad_id,
            recursoTipo: 'Plan',
            recursoId: $id,
            valoresAnteriores: ['nombre' => 'Anterior'],
            valoresNuevos: ['nombre' => 'Nuevo'],
            camposPermitidos: ['nombre']
        );
    }

    public function test_historial_recurso_respeta_identidad_y_entidad(): void
    {
        $usuario = $this->usuario();
        $otro = User::factory()->create(['entidad_id' => Entidad::factory()->create()->id]);
        $origen = $this->registro($usuario);
        $this->registro($usuario);
        $this->registro($usuario, 'planes', 2);
        $this->registro($usuario, 'proyectos');
        $ajeno = $this->registro($otro);

        $this->actingAs($usuario)->get(route('auditoria.recurso', $origen->id))
            ->assertOk()->assertViewHas('registros', fn ($p) => $p->total() === 2)
            ->assertSee('Anterior')->assertSee('Nuevo');
        $this->get(route('auditoria.recurso', $ajeno->id))->assertNotFound();
        $this->get(route('auditoria.recurso.exportar', ['id' => $ajeno->id, 'formato' => 'excel']))->assertNotFound();
    }

    public function test_exportaciones_requieren_permiso(): void
    {
        $usuario = $this->usuario([]);
        $registro = $this->registro($usuario);
        $ruta = route('auditoria.exportar', ['seccion' => 'bitacora', 'formato' => 'excel']);
        $this->get($ruta)->assertRedirect(route('login'));
        $this->actingAs($usuario)->get($ruta)->assertForbidden();
        $this->get(route('auditoria.recurso', $registro->id))->assertForbidden();
    }

    public function test_excel_respeta_filtros_y_no_ejecuta_formulas(): void
    {
        $usuario = $this->usuario();
        $otro = User::factory()->create(['entidad_id' => Entidad::factory()->create()->id]);
        $this->registro($usuario, descripcion: '=1+1');
        $this->registro($usuario, 'proyectos');
        $this->registro($otro, descripcion: 'Registro ajeno');
        $respuesta = $this->actingAs($usuario)->get(route('auditoria.exportar', [
            'seccion' => 'bitacora', 'formato' => 'excel', 'modulo' => 'planes',
            'entidad_id' => $otro->entidad_id,
        ]))->assertOk();
        $archivo = tempnam(sys_get_temp_dir(), 'auditoria');
        try {
            file_put_contents($archivo, $respuesta->streamedContent());
            $libro = IOFactory::createReader('Xlsx')->load($archivo);
            $hoja = $libro->getActiveSheet();
            $this->assertSame(2, $hoja->getHighestDataRow());
            $this->assertSame('=1+1', $hoja->getCell('K2')->getValue());
            $this->assertSame('s', $hoja->getCell('K2')->getDataType());
            $libro->disconnectWorksheets();
        } finally {
            unlink($archivo);
        }
    }

    public function test_pdf_genera_documento_valido(): void
    {
        $usuario = $this->usuario();
        $registro = $this->registro($usuario);
        $respuesta = $this->actingAs($usuario)->get(route('auditoria.recurso.exportar', [
            'id' => $registro->id, 'formato' => 'pdf',
        ]))->assertOk();
        $this->assertStringStartsWith('%PDF-', $respuesta->getContent());
    }

    public function test_seguridad_no_admite_historial_individual(): void
    {
        $usuario = $this->usuario();
        $registro = $this->registro($usuario, 'seguridad');
        $this->actingAs($usuario)->get(route('auditoria.recurso', $registro->id))->assertNotFound();
    }
}
