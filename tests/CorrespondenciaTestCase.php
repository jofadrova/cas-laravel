<?php

namespace Tests;

use App\Correspondencia\Models\User as DocumentaryUser;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

abstract class CorrespondenciaTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Production uses one database with separate table prefixes.
        DB::connection('correspondencia')->setPdo(DB::connection()->getPdo());
        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_06_15_184042_create_permission_tables.php',
            '2026_06_15_184522_alter_users_table_for_cas.php',
            '2026_11_30_000000_integrate_correspondencia.php',
            '2026_11_30_010000_unify_correspondencia_permissions.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }

    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($user instanceof DocumentaryUser) {
            $account = $user->scasAccount ?? User::firstOrCreate(['username' => 'test-'.$user->id], [
                'name' => $user->name, 'email' => 'test-'.$user->id.'@scas.test',
                'password' => 'password', 'estado' => 'ACTIVO',
            ]);
            $user->update(['scas_user_id' => $account->id]);
            $user = $account;
        }
        return parent::actingAs($user, $guard);
    }

    protected function getConnection($connection = null, $table = null)
    {
        return DB::connection($connection ?? 'correspondencia');
    }
}
