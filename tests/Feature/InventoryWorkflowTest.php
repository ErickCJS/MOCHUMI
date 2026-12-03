<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Office;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Office $office;

    protected function setUp(): void
    {
        parent::setUp();

        $this->office = Office::create(['name' => 'Oficina de pruebas', 'active' => true]);
        $this->admin = User::create([
            'username' => 'admin-test',
            'full_name' => 'Administrador de pruebas',
            'password_hash' => Hash::make('password-de-prueba'),
            'role' => 'admin',
            'active' => true,
        ]);
    }

    public function test_administrator_can_manage_an_asset_and_export_inventory(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/assets', [
                'code' => 'TEST-001',
                'name' => 'Equipo de prueba',
                'state' => 'Bueno',
                'situation' => 'D',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $asset = Asset::where('code', 'TEST-001')->firstOrFail();

        $this->postJson('/api/assets/movements', [
            'asset_id' => $asset->id,
            'movement_type' => 'Asignación',
            'recipient' => 'Responsable de pruebas',
            'office' => $this->office->name,
            'movement_date' => '2026-12-02',
        ])->assertOk();

        $this->getJson('/api/assets')->assertOk()->assertJsonCount(1, 'assets');
        $this->getJson('/api/assets/history?id='.$asset->id)->assertOk()->assertJsonCount(1, 'movements');
        $this->get('/exports/excel')->assertOk();
        $this->get('/exports/pdf')->assertOk();
        $this->getJson('/api/activity')->assertOk()->assertJsonPath('events.0.entity', 'bien');
    }

    public function test_asset_cannot_be_assigned_twice_without_a_return(): void
    {
        $asset = Asset::create([
            'code' => 'TEST-DOUBLE-ASSIGN',
            'name' => 'Bien de prueba',
            'situation' => 'U',
            'state' => 'Bueno',
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->postJson('/api/assets/movements', [
                'asset_id' => $asset->id,
                'movement_type' => 'Asignación',
                'recipient' => 'Otro responsable',
                'office' => $this->office->name,
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('movimientos_bienes', 0);
    }

    public function test_asset_cannot_be_returned_when_it_is_not_assigned(): void
    {
        $asset = Asset::create([
            'code' => 'TEST-RETURN-UNASSIGNED',
            'name' => 'Bien en almacén',
            'situation' => 'D',
            'state' => 'Bueno',
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->postJson('/api/assets/movements', [
                'asset_id' => $asset->id,
                'movement_type' => 'Devolución',
                'received_by' => 'Administrador de pruebas',
                'return_state' => 'Bueno',
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('movimientos_bienes', 0);
    }

    public function test_user_can_request_and_administrator_can_close_a_return(): void
    {
        $asset = Asset::create([
            'code' => 'TEST-RETURN-001',
            'name' => 'Bien asignado de prueba',
            'office' => $this->office->name,
            'responsible' => 'Usuario de pruebas',
            'situation' => 'U',
            'state' => 'Bueno',
            'active' => true,
        ]);
        $user = User::create([
            'username' => 'user-test',
            'full_name' => 'Usuario de pruebas',
            'office_id' => $this->office->id,
            'password_hash' => Hash::make('password-de-prueba'),
            'role' => 'usuario',
            'active' => true,
        ]);

        $request = $this->actingAs($user)
            ->postJson('/api/return-requests', ['asset_id' => $asset->id, 'request_notes' => 'Fin de asignación'])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->postJson('/api/return-requests/close', [
                'id' => $request->json('id'),
                'decision' => 'Aprobada',
                'return_state' => 'Bueno',
                'received_by' => 'Administrador de pruebas',
            ])
            ->assertOk();

        $this->assertDatabaseHas('bienes', [
            'id' => $asset->id,
            'situation' => 'D',
            'office' => '',
            'responsible' => '',
        ]);
        $this->assertDatabaseHas('movimientos_bienes', ['asset_id' => $asset->id, 'movement_type' => 'Devolución']);
    }

    public function test_administrator_can_manage_offices_users_and_password(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/offices', ['name' => 'Oficina creada por API', 'email' => 'oficina@example.test'])
            ->assertOk();

        $officeId = Office::where('name', 'Oficina creada por API')->value('id');
        $this->postJson('/api/users', [
            'full_name' => 'Cuenta creada por API',
            'username' => 'cuenta-api',
            'email' => 'cuenta@example.test',
            'office_id' => $officeId,
            'role' => 'usuario',
            'password' => 'password-de-prueba',
        ])->assertOk();

        $this->getJson('/api/offices')->assertOk()->assertJsonFragment(['name' => 'Oficina creada por API']);
        $this->getJson('/api/users')->assertOk()->assertJsonFragment(['username' => 'cuenta-api']);
        $this->postJson('/api/account/password', [
            'old_password' => 'password-de-prueba',
            'new_password' => 'nueva-password-de-prueba',
        ])->assertOk();
        $this->assertTrue(Hash::check('nueva-password-de-prueba', $this->admin->fresh()->password_hash));
    }


    public function test_user_password_hash_is_never_written_to_activity_log(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/users', [
                'full_name' => 'Usuario de auditoría',
                'username' => 'usuario-auditoria',
                'email' => 'auditoria@example.test',
                'role' => 'usuario',
                'password' => 'clave-segura-prueba',
            ])
            ->assertOk();

        $event = DB::table('registro_actividades')
            ->where('entity', 'usuario')
            ->latest('id')
            ->first();

        $this->assertNotNull($event);
        $this->assertStringNotContainsString('password_hash', (string) $event->after_data);
        $this->assertStringNotContainsString('clave-segura-prueba', (string) $event->after_data);
    }

    public function test_administrator_can_preview_and_confirm_an_excel_inventory_import(): void
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setCellValue('D7', 'Responsable de importación');
        $sheet->setCellValue('D8', 'Unidad de pruebas');
        $sheet->setCellValue('D9', 'Oficina importada');
        $sheet->setCellValue('D10', 'Dirección de pruebas');
        $sheet->setCellValue('A13', 1);
        $sheet->setCellValue('B13', 'TEST-IMPORT-001');
        $sheet->setCellValue('D13', 'Bien importado de prueba');
        $sheet->setCellValue('N13', 'Bueno');
        $path = tempnam(sys_get_temp_dir(), 'mochumi-import-');
        (new Xlsx($book))->save($path);

        try {
            $preview = $this->actingAs($this->admin)
                ->post('/api/import/preview', ['workbook' => new UploadedFile($path, 'ficha.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true)])
                ->assertOk()
                ->assertJsonPath('total', 1);

            $this->postJson('/api/import/confirm', ['token' => $preview->json('token')])
                ->assertOk()
                ->assertJsonPath('imported', 1);
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('bienes', ['code' => 'TEST-IMPORT-001', 'name' => 'Bien importado de prueba']);
        $this->assertDatabaseHas('oficinas', ['name' => 'Oficina importada']);
    }

    public function test_admin_seeder_is_idempotent_and_preserves_existing_password(): void
    {
        putenv('MOCHUMI_ADMIN_PASSWORD=clave-inicial-segura-2026');
        $_ENV['MOCHUMI_ADMIN_PASSWORD'] = 'clave-inicial-segura-2026';
        $_SERVER['MOCHUMI_ADMIN_PASSWORD'] = 'clave-inicial-segura-2026';

        $this->seed(\Database\Seeders\AdminUserSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertSame('admin@mochumi.gob.pe', $admin->email);
        $this->assertSame(1, (int) $admin->active);
        $originalHash = $admin->password_hash;

        putenv('MOCHUMI_ADMIN_PASSWORD=otra-clave-no-debe-aplicarse');
        $_ENV['MOCHUMI_ADMIN_PASSWORD'] = 'otra-clave-no-debe-aplicarse';
        $_SERVER['MOCHUMI_ADMIN_PASSWORD'] = 'otra-clave-no-debe-aplicarse';

        $this->seed(\Database\Seeders\AdminUserSeeder::class);

        $this->assertSame($originalHash, $admin->fresh()->password_hash);
    }


    public function test_inventory_datatable_returns_filtered_server_side_rows(): void
    {
        Asset::create([
            'code' => 'TEST-TABLE-001',
            'name' => 'Laptop institucional',
            'brand' => 'Lenovo',
            'office' => $this->office->name,
            'state' => 'Bueno',
            'situation' => 'U',
            'active' => true,
        ]);
        Asset::create([
            'code' => 'TEST-TABLE-002',
            'name' => 'Impresora institucional',
            'brand' => 'Epson',
            'office' => $this->office->name,
            'state' => 'Regular',
            'situation' => '',
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/assets/table?draw=4&start=0&length=10&search%5Bvalue%5D=Laptop')
            ->assertOk()
            ->assertJsonPath('draw', 4)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.code', 'TEST-TABLE-001');
    }



    public function test_initial_inventory_seeder_retries_missing_rows_without_deleting_existing_data(): void
    {
        Artisan::shouldReceive('call')
            ->once()
            ->with('inventory:import-initial', ['--force' => true])
            ->andReturn(0);
        Artisan::shouldReceive('output')->once()->andReturn('');

        $this->seed(\\Database\\Seeders\\InitialInventorySeeder::class);
    }


}
