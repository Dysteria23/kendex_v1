<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use App\Support\Dates;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración del caso de estudio SOLOCAR, según el anteproyecto (Tabla 1 y roles):
 * 6 departamentos con su presupuesto mensual (total RD$660,000), 2 administradores,
 * 5 supervisores, 3 integrantes de Finanzas y empleados de ejemplo.
 * Solo para entornos de desarrollo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Este seeder crea usuarios con contraseña conocida y no debe ejecutarse en producción.');

            return;
        }

        $password = 'Kendex#2026';
        $slug = fn (string $name) => str($name)->ascii()->slug()->toString();

        $departments = collect([
            ['Operaciones y Logística', 250000],
            ['Ventas', 120000],
            ['Almacén', 80000],
            ['Tecnología', 100000],
            ['Administración y Finanzas', 60000],
            ['Dirección General', 50000],
        ])->mapWithKeys(fn ($d) => [$d[0] => Department::firstOrCreate(['name' => $d[0]], ['budget_monthly' => $d[1]])]);

        $make = fn (string $email, string $name, Role $role, string $dept, string $position) => User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password, 'role' => $role, 'department_id' => $departments[$dept]->id, 'position' => $position]
        );

        // Dos administradores (la dirección). Nadie aprueba lo suyo, por eso son dos.
        $make('admin@solocar.test', 'Roberto Alfonso Peralta Valdez', Role::Admin, 'Dirección General', 'Director Operativo y Financiero');
        $make('admin2@solocar.test', 'Administrador alterno', Role::Admin, 'Dirección General', 'Dirección General');

        // Tres integrantes del equipo de Finanzas.
        foreach ([1, 2, 3] as $i) {
            $make($i === 1 ? 'finanzas@solocar.test' : "finanzas{$i}@solocar.test", "Analista de Finanzas {$i}",
                Role::Finance, 'Administración y Finanzas', 'Equipo de Finanzas');
        }

        // Cinco supervisores: dos en Operaciones y Logística y uno en Ventas, Almacén y Tecnología.
        foreach (['Operaciones y Logística' => 2, 'Ventas' => 1, 'Almacén' => 1, 'Tecnología' => 1] as $dept => $count) {
            for ($i = 1; $i <= $count; $i++) {
                $suffix = $i > 1 ? (string) $i : '';
                $supervisor = $make("supervisor{$suffix}.{$slug($dept)}@solocar.test",
                    'Supervisor ' . ($i > 1 ? "{$i} " : '') . "de {$dept}", Role::Supervisor, $dept, 'Supervisor');

                if ($i === 1) {
                    $departments[$dept]->update(['supervisor_id' => $supervisor->id]);
                }
            }
        }

        // Empleados de ejemplo (en la empresa son 25: choferes, personal de almacén y vendedores).
        foreach (['Operaciones y Logística' => 2, 'Ventas' => 1, 'Almacén' => 1, 'Tecnología' => 1, 'Administración y Finanzas' => 1] as $dept => $count) {
            for ($i = 1; $i <= $count; $i++) {
                $suffix = $i > 1 ? (string) $i : '';
                $make("empleado{$suffix}.{$slug($dept)}@solocar.test", "Empleado {$i} de {$dept}", Role::Employee, $dept, 'Colaborador');
            }
        }

        foreach (['Combustible', 'Alimentación', 'Transporte', 'Equipos', 'Servicios', 'Materiales de Oficina', 'Otros'] as $name) {
            Category::firstOrCreate(['name' => $name, 'parent_id' => null]);
        }

        $now = Dates::now();
        foreach ($departments as $department) {
            Budget::firstOrCreate(
                ['department_id' => $department->id, 'category_id' => null, 'year' => $now->year, 'month' => $now->month],
                ['amount_assigned' => $department->budget_monthly]
            );
        }

        $this->command?->info("Datos de SOLOCAR creados. Contraseña de todos: {$password}");
    }
}
