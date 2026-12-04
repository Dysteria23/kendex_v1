<?php

namespace Database\Seeders;

use App\Enums\ExpenseStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de prueba del caso SOLOCAR para Kendex.
 * 11 usuarios (@solocar.com), 6 departamentos, 7 categorías y gastos del mes pasado y del actual
 * en distintos estados (pendiente, aprobado, pagado, rechazado), con su historial de aprobaciones,
 * pagos y presupuestos (asignado / comprometido / ejecutado).
 * Solo para desarrollo: todos los usuarios usan la misma contraseña conocida.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Este seeder crea usuarios con contraseña conocida y no debe ejecutarse en producción.');

            return;
        }

        if (DB::table('expenses')->exists()) {
            $this->command?->error('La tabla expenses ya tiene datos. Usa "php artisan migrate:fresh --seed" (haz un respaldo antes).');

            return;
        }

        $password = 'Kendex#2026';
        $now = CarbonImmutable::instance(Dates::now());

        // ---------- Estados del gasto (se leen del enum para no depender de los textos exactos) ----------
        $pendingValue = ExpenseStatus::Pending->value;
        $findStatus = function (string ...$needles) use ($pendingValue): string {
            foreach (ExpenseStatus::cases() as $case) {
                $value = mb_strtolower($case->value);
                if ($case->value === $pendingValue || str_contains($value, 'pend')) {
                    continue;
                }
                foreach ($needles as $needle) {
                    if (str_contains($value, $needle)) {
                        return $case->value;
                    }
                }
            }

            throw new \RuntimeException('No encontré en ExpenseStatus un estado con: ' . implode('/', $needles)
                . '. Valores disponibles: ' . implode(', ', array_map(fn ($c) => $c->value, ExpenseStatus::cases())));
        };
        $status = [
            'pendiente' => $pendingValue,
            'aprobado' => $findStatus('aprob'),
            'pagado' => $findStatus('pagad', 'pago'),
            'rechazado' => $findStatus('rechaz'),
        ];

        // ---------- Departamentos (Tabla 1 del anteproyecto, total RD$660,000) ----------
        $departments = collect([
            ['Operaciones y Logística', 250000],
            ['Ventas', 120000],
            ['Almacén', 80000],
            ['Tecnología', 100000],
            ['Administración y Finanzas', 60000],
            ['Dirección General', 50000],
        ])->mapWithKeys(fn ($d) => [$d[0] => Department::firstOrCreate(['name' => $d[0]], ['budget_monthly' => $d[1]])]);

        // ---------- Usuarios ----------
        $people = [
            // clave      nombre                  correo                         rol                 departamento                 cargo                                   teléfono
            'jonathan' => ['Jonathan Rodríguez',  'jonathan.rodriguez@solocar.com', Role::Admin,      'Dirección General',         'Director General',                      '809-555-0101'],
            'mario'    => ['Mario Pimentel',      'mario.pimentel@solocar.com',     Role::Admin,      'Dirección General',         'Subdirector Administrativo',            '829-555-0108'],
            'deylis'   => ['Deylis Franco',       'deylis.franco@solocar.com',      Role::Finance,    'Administración y Finanzas', 'Encargada de Finanzas',                 '829-555-0102'],
            'jenfer'   => ['Jenfer de Jesús',     'jenfer.dejesus@solocar.com',     Role::Finance,    'Administración y Finanzas', 'Analista de Finanzas',                  '849-555-0103'],
            'luis'     => ['Luis A. Veloz',       'luis.veloz@solocar.com',         Role::Supervisor, 'Operaciones y Logística',   'Supervisor de Operaciones y Logística', '809-555-0104'],
            'geraldo'  => ['Geraldo Narváez',     'geraldo.narvaez@solocar.com',    Role::Supervisor, 'Ventas',                    'Supervisor de Ventas',                  '829-555-0105'],
            'dionis'   => ['Dionis Pérez',        'dionis.perez@solocar.com',       Role::Supervisor, 'Almacén',                   'Supervisor de Almacén',                 '849-555-0106'],
            'juanv'    => ['Juan Vargas',         'juan.vargas@solocar.com',        Role::Supervisor, 'Tecnología',                'Supervisor de Tecnología',              '809-555-0107'],
            'juand'    => ['Juan D. Jesús',       'juan.dejesus@solocar.com',       Role::Employee,   'Operaciones y Logística',   'Chofer',                                '849-555-0109'],
            'marta'    => ['Marta Rodríguez',     'marta.rodriguez@solocar.com',    Role::Employee,   'Ventas',                    'Vendedora',                             '809-555-0110'],
            'javier'   => ['Javier Rodríguez',    'javier.rodriguez@solocar.com',   Role::Employee,   'Almacén',                   'Auxiliar de Almacén',                   '829-555-0111'],
        ];

        $users = [];
        foreach ($people as $key => [$name, $email, $role, $dept, $position, $phone]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $name,
                'password' => $password,
                'role' => $role,
                'department_id' => $departments[$dept]->id,
                'position' => $position,
                'phone' => $phone,
                'active' => true,
                'email_verified_at' => $now,
            ])->save();
            $users[$key] = $user;
        }

        // Supervisor de cada departamento operativo.
        $supervisorOf = [
            'Operaciones y Logística' => 'luis',
            'Ventas' => 'geraldo',
            'Almacén' => 'dionis',
            'Tecnología' => 'juanv',
        ];
        foreach ($supervisorOf as $dept => $key) {
            $departments[$dept]->update(['supervisor_id' => $users[$key]->id]);
        }

        // ---------- Categorías ----------
        $categories = collect(['Combustible', 'Alimentación', 'Transporte', 'Equipos', 'Servicios', 'Materiales de Oficina', 'Otros'])
            ->mapWithKeys(fn ($n) => [$n => Category::firstOrCreate(['name' => $n, 'parent_id' => null])]);

        // ---------- Gastos ----------
        // [usuario, categoría, subtotal, lleva ITBIS, descripción, mes (1 = pasado, 0 = actual), día, estado, comentario]
        $rows = [
            ['juand',    'Combustible',           4500,  false, 'Combustible camión ruta Santiago',           1, 3,  'pagado'],
            ['marta',    'Transporte',            2300,  false, 'Transporte visitas a clientes',              1, 6,  'pagado'],
            ['luis',     'Transporte',            12500, true,  'Flete de mercancía a Puerto Plata',          1, 7,  'pagado'],
            ['javier',   'Equipos',               18500, true,  'Carretilla hidráulica para almacén',         1, 9,  'pagado'],
            ['juand',    'Alimentación',          1850,  true,  'Almuerzo equipo de choferes',                1, 10, 'pagado'],
            ['juanv',    'Equipos',               42000, true,  'Laptop para soporte técnico',                1, 12, 'pagado'],
            ['deylis',   'Materiales de Oficina', 2750,  true,  'Papelería y tóner para impresoras',          1, 14, 'pagado'],
            ['geraldo',  'Alimentación',          6800,  true,  'Almuerzo con cliente corporativo',           1, 15, 'pagado'],
            ['dionis',   'Servicios',             7400,  true,  'Mantenimiento preventivo del montacargas',   1, 18, 'aprobado'],
            ['marta',    'Materiales de Oficina', 3200,  true,  'Impresión de catálogos de productos',        1, 21, 'rechazado', 'El comprobante fiscal no es legible, favor volver a subirlo.'],
            ['juand',    'Combustible',           5200,  false, 'Combustible ruta Este (La Romana)',          1, 24, 'pagado'],
            ['juanv',    'Servicios',             9800,  true,  'Renovación anual de licencias de software',  1, 25, 'pagado'],
            ['jonathan', 'Alimentación',          5600,  true,  'Reunión mensual de directivos',              1, 28, 'pagado'],

            ['juanv',    'Servicios',             6500,  true,  'Internet de respaldo para oficina',          0, 1,  'pagado'],
            ['juand',    'Combustible',           4800,  false, 'Combustible camión ruta Santiago',           0, 2,  'pagado'],
            ['marta',    'Transporte',            2900,  false, 'Transporte visitas a clientes',              0, 3,  'aprobado'],
            ['luis',     'Transporte',            15000, true,  'Alquiler de camión adicional por temporada', 0, 4,  'aprobado'],
            ['javier',   'Materiales de Oficina', 3600,  true,  'Cinta adhesiva y cajas de embalaje',         0, 5,  'pagado'],
            ['juand',    'Alimentación',          1650,  true,  'Almuerzo en ruta de entregas',               0, 6,  'pendiente_admin'],
            ['jenfer',   'Servicios',             3900,  true,  'Servicio de mensajería bancaria',            0, 7,  'aprobado'],
            ['geraldo',  'Otros',                 4500,  true,  'Material promocional para feria comercial',  0, 8,  'pendiente_admin'],
            ['mario',    'Transporte',            8700,  false, 'Viaje a reunión con proveedores en Santiago', 0, 9, 'pendiente_admin'],
            ['juanv',    'Equipos',               35000, true,  'Switch de red de 24 puertos',                0, 10, 'rechazado', 'Supera lo previsto; presentar al menos dos cotizaciones.'],
            ['javier',   'Equipos',               22000, true,  'Estantería metálica para pasillo B',         0, 11, 'pendiente_sup'],
            ['marta',    'Alimentación',          1200,  true,  'Refrigerio para reunión con cliente',        0, 12, 'pendiente_sup'],
            ['dionis',   'Combustible',           3300,  false, 'Combustible montacargas',                    0, 13, 'pendiente_admin'],
        ];

        $dateOf = function (int $monthsAgo, int $day) use ($now): CarbonImmutable {
            $base = $monthsAgo ? $now->subMonthNoOverflow()->startOfMonth() : $now->startOfMonth();
            $max = $monthsAgo ? $base->daysInMonth : $now->day;

            return $base->setDay(min($day, $max))->setTime(9, 0);
        };
        $notAfterNow = fn (CarbonImmutable $d) => $d->lessThan($now) ? $d : $now;

        usort($rows, fn ($a, $b) => $dateOf($a[5], $a[6]) <=> $dateOf($b[5], $b[6]));

        $counters = [];
        $budgetTotals = []; // [dept_id][Y-m] => ['committed' => x, 'executed' => y]
        $i = 0;

        foreach ($rows as $row) {
            [$userKey, $catName, $subtotal, $hasItbis, $description, $monthsAgo, $day, $state] = $row;
            $comment = $row[8] ?? null;
            $i++;

            $creator = $users[$userKey];
            $deptName = $people[$userKey][3];
            $deptId = $departments[$deptName]->id;
            $isEmployee = $people[$userKey][2] === Role::Employee;
            $supervisor = $users[$supervisorOf[$deptName] ?? 'jonathan'] ?? null;
            $admin = $userKey === 'jonathan' ? $users['mario'] : $users['jonathan'];
            $payer = $userKey === 'deylis' ? $users['jenfer'] : $users['deylis'];

            $date = $dateOf($monthsAgo, $day);
            $itbis = $hasItbis ? round($subtotal * 0.18, 2) : 0;
            $amount = $subtotal + $itbis;
            $year = $date->year;
            $counters[$year] = ($counters[$year] ?? 0) + 1;

            $finalStatus = match ($state) {
                'pendiente_sup', 'pendiente_admin' => $status['pendiente'],
                default => $status[$state],
            };
            $stage = match (true) {
                $state === 'pendiente_sup' => 'supervisor',
                $state === 'rechazado' && $isEmployee => 'supervisor',
                default => 'admin',
            };
            $period = in_array($state, ['aprobado', 'pagado'], true) ? $date->format('Y-m') : null;

            $expenseId = DB::table('expenses')->insertGetId([
                'number' => sprintf('GS-%d-%06d', $year, $counters[$year]),
                'user_id' => $creator->id,
                'department_id' => $deptId,
                'category_id' => $categories[$catName]->id,
                'amount' => $amount,
                'subtotal' => $subtotal,
                'itbis_amount' => $itbis,
                'rnc_provider' => $hasItbis ? '13' . str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT) : null,
                'ncf' => $hasItbis ? 'B01' . str_pad((string) (100 + $i), 8, '0', STR_PAD_LEFT) : null,
                'description' => $description,
                'expense_date' => $date->toDateString(),
                'status' => $finalStatus,
                'approval_stage' => $stage,
                'budget_period' => $period,
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            // Historial de aprobaciones
            $log = fn (User $by, string $action, int $plusDays, ?string $text = null) => DB::table('approvals')->insert([
                'expense_id' => $expenseId,
                'user_id' => $by->id,
                'action' => $action,
                'comment' => $text,
                'created_at' => $notAfterNow($date->addDays($plusDays)->setTime(10, 0)),
            ]);

            if ($state === 'rechazado') {
                $log($isEmployee ? $supervisor : $admin, 'reject', 1, $comment);
            }
            if (in_array($state, ['pendiente_admin', 'aprobado', 'pagado'], true) && $isEmployee) {
                $log($supervisor, 'approve', 1, 'Aprobado por el supervisor.');
            }
            if (in_array($state, ['aprobado', 'pagado'], true)) {
                $log($admin, 'approve', 2, 'Aprobado por la dirección.');
            }
            if ($state === 'pagado') {
                $paidAt = $notAfterNow($date->addDays(4));
                $log($payer, 'pay', 4, 'Pago registrado por Finanzas.');
                DB::table('payments')->insert([
                    'expense_id' => $expenseId,
                    'method' => $i % 3 === 0 ? 'cheque' : 'transferencia',
                    'reference' => sprintf('TRF-%s-%04d', $paidAt->format('Ymd'), $i),
                    'paid_at' => $paidAt->toDateString(),
                    'recorded_by' => $payer->id,
                ]);
            }

            if ($period) {
                $key = $state === 'pagado' ? 'executed' : 'committed';
                $budgetTotals[$deptId][$period][$key] = ($budgetTotals[$deptId][$period][$key] ?? 0) + $amount;
            }
        }

        // ---------- Presupuestos del mes pasado y del actual ----------
        foreach ([$now->subMonthNoOverflow(), $now] as $month) {
            $period = $month->format('Y-m');
            foreach ($departments as $department) {
                DB::table('budgets')->updateOrInsert(
                    ['department_id' => $department->id, 'category_id' => null, 'year' => $month->year, 'month' => $month->month],
                    [
                        'amount_assigned' => $department->budget_monthly,
                        'amount_committed' => $budgetTotals[$department->id][$period]['committed'] ?? 0,
                        'amount_executed' => $budgetTotals[$department->id][$period]['executed'] ?? 0,
                        'closed' => false,
                        'created_at' => $month->startOfMonth(),
                        'updated_at' => $now,
                    ]
                );
            }
        }

        $this->command?->info('Datos de SOLOCAR creados: ' . count($users) . ' usuarios y ' . count($rows) . " gastos. Contraseña de todos: {$password}");
    }
}
