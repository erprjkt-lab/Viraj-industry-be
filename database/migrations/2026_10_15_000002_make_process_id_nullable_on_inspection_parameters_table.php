<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropProcessIdForeignKey();

        DB::statement('ALTER TABLE inspection_parameters MODIFY process_id BIGINT UNSIGNED NULL');

        DB::statement('ALTER TABLE inspection_parameters ADD CONSTRAINT inspection_parameters_process_id_foreign FOREIGN KEY (process_id) REFERENCES processes (id) ON DELETE RESTRICT');

        // Raw-material parameters created with a process_id=0 placeholder (before
        // the column allowed NULL) never had a real process to belong to — null
        // them out so they match the same "process_id IS NULL" branch the listing
        // query and the API's own create path use for RM items.
        DB::table('inspection_parameters')->where('process_id', 0)->update(['process_id' => null]);
    }

    public function down(): void
    {
        $this->dropProcessIdForeignKey();

        DB::statement('ALTER TABLE inspection_parameters MODIFY process_id BIGINT UNSIGNED NOT NULL');

        DB::statement('ALTER TABLE inspection_parameters ADD CONSTRAINT inspection_parameters_process_id_foreign FOREIGN KEY (process_id) REFERENCES processes (id) ON DELETE RESTRICT');
    }

    protected function dropProcessIdForeignKey(): void
    {
        $constraint = DB::selectOne(
            "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inspection_parameters'
               AND COLUMN_NAME = 'process_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
        );

        if ($constraint) {
            DB::statement("ALTER TABLE inspection_parameters DROP FOREIGN KEY `{$constraint->name}`");
        }
    }
};
