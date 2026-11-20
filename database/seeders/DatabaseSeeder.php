<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Nonaktifkan foreign key checks
        Schema::disableForeignKeyConstraints();

        // Truncate all tables in correct order
        $tables = [
            // Tabel Stok & Opname
            'product_stock_opnames',
            'product_stocks',
            
            // Tabel Paket & Detail
            'package_details',
            'package_benefits',
            'packages',
            'token_packages',

            // Tabel Tiket & Lampiran
            'ticket_client_detail_attachments',
            'ticket_solvings',
            'ticket_client_details',
            'ticket_clients',
            'ticket_sub_categories',
            'ticket_categories',
            'message_templates',

            // Tabel Produk & Master IoT
            'products',
            'product_categories',
            'notifications',
            'notification_types',
            'models',
            'grain_types',
            'iot_devices',
            'iot_types',
            'component_categories',
            'operation_types',
            'agitator_thresholds',
            'blower_thresholds',

            // Tabel Gudang, Alamat, Klien & User
            'bed_dryers',
            'warehouses',
            'addresses',
            'clients',
            'users',
            'roles',

            // Tabel Setting & Unit
            'units',
            'installation_costs',
            'settings',
            'landing_settings',
            'landing_contents',
            'testimonials',
        ];

        foreach ($tables as $table) {
            DB::table($table)->truncate();
        }

        // Call seeders in correct order (Parent/Master first, then Children/Dependent)
        $this->call([
            // 1. Roles & Users (Master Akun)
            RoleSeeder::class,
            SuperAdminUserSeeder::class,
            AdminUserSeeder::class,
            TechnicianUserSeeder::class,
            ClientSeeder::class,

            // 2. Lokasi & Fasilitas
            AddressSeeder::class,
            WarehouseSeeder::class,
            BedDryerSeeder::class,

            // 3. Master Data & Lookup
            UnitSeeder::class,
            InstallationCostSeeder::class,
            ComponentCategorySeeder::class,
            OperationTypeSeeder::class,
            AgitatorThresholdSeeder::class,
            BlowerThresholdSeeder::class,
            IotTypesSeeder::class,
            IotDeviceSeeder::class,
            GrainTypeSeeder::class,
            ModelSeeder::class,
            ProductCategorySeeder::class,

            // 4. Produk & Manajemen Stok
            ProductSeeder::class,
            ProductStockSeeder::class,
            ProductStockOpnameSeeder::class,

            // 5. Paket & Benefit
            TokenPackageSeeder::class,
            IotPackageSeeder::class,
            IotPackageBenefitSeeder::class,
            NotificationTypeSeeder::class,
            IotPackageDetailSeeder::class,

            // 6. Tiket & Pesan
            TicketCategorySeeder::class,
            TicketSubCategorySeeder::class,
            MessageTemplateSeeder::class,
            TicketSeeder::class,

            // 7. Pengaturan & Landing Page CMS
            SettingsSeeder::class,
            LandingPageCmsSeeder::class,
        ]);

        Schema::enableForeignKeyConstraints();

        // Sinkronkan otomatis semua sequence PostgreSQL setelah seeder selesai
        if (DB::getDriverName() === 'pgsql') {
            foreach ($tables as $table) {
                try {
                    DB::statement("
                        DO $$
                        DECLARE
                            max_id bigint;
                            seq_name text;
                        BEGIN
                            seq_name := pg_get_serial_sequence('{$table}', 'id');
                            IF seq_name IS NOT NULL THEN
                                EXECUTE 'SELECT MAX(id) FROM \"{$table}\"' INTO max_id;
                                IF max_id IS NULL OR max_id = 0 THEN
                                    PERFORM setval(seq_name, 1, false);
                                ELSE
                                    PERFORM setval(seq_name, max_id, true);
                                END IF;
                            END IF;
                        END $$;
                    ");
                } catch (\Exception $e) {
                    // Abaikan jika tabel tidak ber-sequence ID
                }
            }
        }

        $this->command->info('Database seeding completed successfully!');
    }
}