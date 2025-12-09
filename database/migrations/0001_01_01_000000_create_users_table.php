<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Jika tabel users belum ada, buat dulu (kolom minimal + siswa_id)
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('username')->unique()->nullable();
                $table->string('name')->nullable();
                $table->string('email')->unique()->nullable();
                $table->string('no_wa')->nullable();
                $table->string('role')->default('siswa');
                $table->string('jabatan')->nullable();
                $table->unsignedBigInteger('siswa_id')->nullable()->index();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });

            // jika tabel siswas ada, tambahkan foreign key (opsional)
            if (Schema::hasTable('siswas')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->foreign('siswa_id')->references('id')->on('siswas')->nullOnDelete();
                });
            }

            return;
        }

        // Kalau tabel sudah ada, tambahkan kolom yang belum ada
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->unique()->nullable()->after('id');
            }
            if (! Schema::hasColumn('users', 'name')) {
                $table->string('name')->nullable()->after('username');
            }
            if (! Schema::hasColumn('users', 'email')) {
                $table->string('email')->unique()->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'no_wa')) {
                $table->string('no_wa')->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('siswa')->after('no_wa');
            }
            if (! Schema::hasColumn('users', 'jabatan')) {
                $table->string('jabatan')->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'siswa_id')) {
                $table->unsignedBigInteger('siswa_id')->nullable()->after('jabatan')->index();
            }
            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('siswa_id');
            }
            if (! Schema::hasColumn('users', 'password')) {
                $table->string('password')->nullable()->after('email_verified_at');
            }
            if (! Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken();
            }
            if (! Schema::hasColumn('users', 'created_at')) {
                $table->timestamps();
            }
        });

        // Jika ada tabel siswas, tambahkan foreign key (hati-hati: hanya jika belum ada FK)
        if (Schema::hasTable('siswas')) {
            // Cek apakah FK sudah ada — beberapa driver tak memberi cara mudah untuk cek FK, jadi bungkus try/catch
            try {
                Schema::table('users', function (Blueprint $table) {
                    // dropForeign jika sudah ada (supaya tidak error saat recreate)
                    // lalu buat foreign key baru
                    // Nama-convention: users_siswa_id_foreign (default Laravel), jika tidak ada ngga masalah karena try/catch
                    if (! $this->foreignKeyExists('users', 'users_siswa_id_foreign')) {
                        $table->foreign('siswa_id')->references('id')->on('siswas')->nullOnDelete();
                    }
                });
            } catch (\Throwable $e) {
                // Jika gagal, jangan gagalkan migration — foreign key opsional.
            }
        }
    }

    public function down()
    {
        // Hapus foreign key (jika ada) lalu kolom-kolom yang ditambahkan
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                // drop foreign key jika ada (bungkus try/catch agar safe)
                try {
                    // common default name: users_siswa_id_foreign
                    $table->dropForeign(['siswa_id']);
                } catch (\Throwable $e) {
                    // ignore
                }

                if (Schema::hasColumn('users', 'siswa_id')) {
                    $table->dropColumn('siswa_id');
                }
                // jika ingin mengembalikan perubahan lain yang kita tambahkan di up(),
                // hapus kolom-kolom tersebut jika ada. (HATI-HATI: jangan drop kolom penting yang sudah ada sebelumnya.)
                if (Schema::hasColumn('users', 'jabatan')) {
                    $table->dropColumn('jabatan');
                }
                if (Schema::hasColumn('users', 'no_wa')) {
                    $table->dropColumn('no_wa');
                }
                if (Schema::hasColumn('users', 'role')) {
                    $table->dropColumn('role');
                }
                if (Schema::hasColumn('users', 'username')) {
                    // HATI-HATI: hanya drop jika kolom ini ditambahkan oleh migration ini.
                    // Jika kamu tidak yakin, komentar baris ini agar tidak menghapus username.
                    // $table->dropColumn('username');
                }
            });
        }
    }

    /**
     * Helper sederhana untuk mencoba mendeteksi keberadaan foreign key berdasarkan nama (tidak 100% portable).
     * Berguna untuk mencegah error saat menambahkan FK yang sudah ada.
     */
    protected function foreignKeyExists(string $tableName, string $foreignName): bool
    {
        try {
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                $dbName = DB::getDatabaseName();
                $exists = DB::selectOne("
                    SELECT CONSTRAINT_NAME
                    FROM information_schema.TABLE_CONSTRAINTS
                    WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?
                ", [$dbName, $tableName, $foreignName]);
                return ! empty($exists);
            }
            // Untuk driver lain, jangan coba-coba — kembalikan false agar kita tidak mendaftarkan duplicate FK
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
};
