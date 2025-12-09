<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * This seeder will create a single admin user if a user with the
     * specified username does not already exist. The username and password
     * are read from environment variables ADMIN_USER / ADMIN_PASS for
     * convenience; defaults are provided below.
     *
     * After seeding, remember to remove or change this account if it's
     * only for initial setup.
     */
    public function run()
    {
        // default credentials (change before use if needed)
        $username = env('ADMIN_USER', 'admin');
        $password = env('ADMIN_PASS', 'Rahasia123');

        // check exists
        if (DB::table('users')->where('username', $username)->exists()) {
            $this->command->info("User '{$username}' already exists. Skipping user seeder.");
        } else {
            DB::table('users')->insert([
                'username'   => $username,
                'no_wa'      => '',
                'password'   => Hash::make($password),
                'role'       => 'admin',
                'jabatan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->command->info("Created user '{$username}' with password '{$password}'.");
        }

        // -------------------------
        // Ensure there is a 'tipes' row (mode): 1 = masuk, 2 = pulang
        // This is idempotent: if table empty -> insert; if not -> update first row.
        // -------------------------
        try {
            $count = DB::table('tipes')->count();
        } catch (\Throwable $e) {
            // If the table doesn't exist yet (migration not run), skip gracefully
            $this->command->warn("Table 'tipes' does not exist yet. Skipping tipes seeder.");
            return;
        }

        if ($count === 0) {
            DB::table('tipes')->insert([
                'mode' => 1, // default to 'masuk'
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->command->info("Inserted default row into 'tipes' (mode=1).");
        } else {
            // update the first row (safe if you only expect one row)
            $firstId = DB::table('tipes')->value('id');
            DB::table('tipes')->where('id', $firstId)->update([
                'mode' => 1,
                'updated_at' => now(),
            ]);
            $this->command->info("Updated existing 'tipes' row (id={$firstId}) to mode=1.");
        }
    }
}
