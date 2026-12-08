<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Grants strictly read-only SELECT privileges on `v_ai_*` views to the AI PostgreSQL role.
 *
 * Useful both locally and after deploying to Neon Serverless PostgreSQL
 * once the read-only role is created in the Neon Console.
 */
class SetupAiReadOnlyRoleCommand extends Command
{
    protected $signature = 'medifin:setup-ai-role {--role= : PostgreSQL role name (defaults to AI_DB_USERNAME)}';

    protected $description = 'Grant read-only SELECT access strictly on v_ai_* views to the AI chatbot PostgreSQL role';

    /**
     * Allowed read-only views exposed to the AI Text-to-SQL connection.
     *
     * @var list<string>
     */
    private const AI_VIEWS = [
        'v_ai_public_shops',
        'v_ai_public_products',
        'v_ai_buyer_orders',
        'v_ai_buyer_order_items',
        'v_ai_vendor_products',
        'v_ai_vendor_orders',
        'v_ai_vendor_monthly_summary',
        'v_ai_admin_shops',
        'v_ai_admin_products',
        'v_ai_admin_orders',
        'v_ai_admin_monthly_summary',
        'v_ai_admin_master_counts',
    ];

    /**
     * Execute the Artisan command to revoke base table privileges and grant SELECT on `v_ai_*` views.
     */
    public function handle(): int
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->error('This command only supports PostgreSQL connections.');

            return self::FAILURE;
        }

        $role = (string) ($this->option('role') ?: config('database.connections.pgsql_ai_ro.username', 'medifin_ai_ro'));

        if (! preg_match('/^[a-z_][a-z0-9_]*$/', $role)) {
            $this->error("Invalid PostgreSQL role identifier: {$role}");

            return self::FAILURE;
        }

        $exists = DB::selectOne('SELECT 1 AS found FROM pg_roles WHERE rolname = ?', [$role]);
        if ($exists === null) {
            $this->warn("Role '{$role}' does not exist yet. Create it in PostgreSQL / Neon Console first, then re-run this command.");

            return self::FAILURE;
        }

        DB::statement("REVOKE ALL ON ALL TABLES IN SCHEMA public FROM \"{$role}\"");
        DB::statement("REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM \"{$role}\"");
        DB::statement("GRANT USAGE ON SCHEMA public TO \"{$role}\"");

        foreach (self::AI_VIEWS as $view) {
            DB::statement("GRANT SELECT ON \"{$view}\" TO \"{$role}\"");
        }

        $this->info('Granted SELECT on '.count(self::AI_VIEWS)." v_ai_* views to role '{$role}'.");

        return self::SUCCESS;
    }
}
