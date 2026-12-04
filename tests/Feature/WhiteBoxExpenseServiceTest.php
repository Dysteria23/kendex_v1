<?php

/*
 * Pruebas de caja blanca de ExpenseService (técnica del camino básico, McCabe 1976).
 *
 * approve(): V(G) = 5 rutas  ->  CB-A1 a CB-A5
 * pay():     V(G) = 7 rutas  ->  CB-P1 a CB-P4 (las rutas 3, 5 y 6 ya las cubren
 *            LivewireFormTest y ExpenseWorkflowTest)
 *
 * Cada prueba indica la ruta del grafo de flujo que recorre (Tablas 19 y 20 de la tesis).
 */

use App\Enums\ExpenseStatus;
use App\Models\Budget;
use App\Models\Payment;
use App\Services\BudgetService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function cbBudget(object $ctx): Budget
{
    return Budget::where('department_id', $ctx->dept->id)->whereNull('category_id')->firstOrFail()->fresh();
}

// ------------------------------------------------------------------ approve()

it('CB-A1 ruta 3: el supervisor aprueba un monto igual al umbral sin escalar', function () {
    $ctx = kendex(500000);
    $e = svc()->create($ctx->employee, expenseData($ctx, 15000));

    svc()->approve($ctx->supervisor, $e);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Approved)
        ->and($e->fresh()->approval_stage)->toBe('supervisor')
        ->and((float) cbBudget($ctx)->amount_committed)->toBe(15000.0);
});

it('CB-A2 ruta 4: un centavo sobre el umbral pasa a la etapa del administrador', function () {
    $ctx = kendex(500000);
    $e = svc()->create($ctx->employee, expenseData($ctx, 15000.01));

    svc()->approve($ctx->supervisor, $e);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Pending)
        ->and($e->fresh()->approval_stage)->toBe('admin')
        ->and((float) cbBudget($ctx)->amount_committed)->toBe(0.0);
});

it('CB-A3 ruta 1: en la etapa del administrador, su aprobación es la final', function () {
    $ctx = kendex(500000);
    $e = svc()->create($ctx->employee, expenseData($ctx, 20000));
    svc()->approve($ctx->supervisor, $e);

    svc()->approve($ctx->admin, $e->fresh());

    expect($e->fresh()->status)->toBe(ExpenseStatus::Approved)
        ->and((float) cbBudget($ctx)->amount_committed)->toBe(20000.0);
});

it('CB-A4 ruta 2: un administrador en la etapa del supervisor aprueba sin escalar', function () {
    $ctx = kendex(500000);
    $e = svc()->create($ctx->employee, expenseData($ctx, 20000));

    svc()->approve($ctx->admin, $e);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Approved)
        ->and($e->fresh()->approval_stage)->toBe('supervisor');
});

it('CB-A5 ruta 5: si el presupuesto se agotó entre la creación y la aprobación, se bloquea', function () {
    $ctx = kendex(1000);
    $first = svc()->create($ctx->employee, expenseData($ctx, 600));
    $second = svc()->create($ctx->employee, expenseData($ctx, 600));

    svc()->approve($ctx->supervisor, $first);

    expect(fn () => svc()->approve($ctx->supervisor, $second->fresh()))
        ->toThrow(ValidationException::class);

    expect($second->fresh()->status)->toBe(ExpenseStatus::Pending)
        ->and((float) cbBudget($ctx)->amount_committed)->toBe(600.0);
});

// ------------------------------------------------------------------ pay()

function cbApproved(object $ctx)
{
    $e = svc()->create($ctx->employee, expenseData($ctx, 800));
    svc()->approve($ctx->supervisor, $e);

    return $e->fresh();
}

it('CB-P1 ruta 1: sin método de pago se rechaza', function () {
    $ctx = kendex();
    $e = cbApproved($ctx);

    expect(fn () => svc()->pay($ctx->finance, $e, ['reference' => 'TRX-1']))
        ->toThrow(ValidationException::class);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Approved);
});

it('CB-P2 ruta 2: una transferencia sin referencia se rechaza aunque traiga comprobante', function () {
    Storage::fake(config('kendex.receipts.disk'));
    $ctx = kendex();
    $e = cbApproved($ctx);

    expect(fn () => svc()->pay($ctx->finance, $e, [
        'method' => 'transferencia',
        'evidence' => [UploadedFile::fake()->image('transferencia.jpg', 600, 400)],
    ]))->toThrow(ValidationException::class);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Approved)
        ->and(Payment::count())->toBe(0);
});

it('CB-P3 ruta 4: un pago en efectivo con solo el comprobante se registra', function () {
    Storage::fake(config('kendex.receipts.disk'));
    $ctx = kendex();
    $e = cbApproved($ctx);

    svc()->pay($ctx->finance, $e, [
        'method' => 'efectivo',
        'evidence' => [UploadedFile::fake()->image('recibo.jpg', 600, 400)],
    ]);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Paid)
        ->and($e->fresh()->payment->evidence())->toHaveCount(1)
        ->and((float) cbBudget($ctx)->amount_executed)->toBe(800.0);
});

it('CB-P4 ruta 7: si falla el registro dentro de la transacción, se revierte y no quedan archivos', function () {
    $disk = config('kendex.receipts.disk');
    Storage::fake($disk);
    $ctx = kendex();
    $e = cbApproved($ctx);

    // Se simula una falla al pasar el monto a ejecutado, después de guardar el comprobante.
    $this->partialMock(BudgetService::class, function ($mock) {
        $mock->shouldReceive('execute')->andThrow(new RuntimeException('Falla simulada'));
    });

    expect(fn () => svc()->pay($ctx->finance, $e, [
        'method' => 'transferencia',
        'reference' => 'TRX-99',
        'evidence' => [UploadedFile::fake()->image('transferencia.jpg', 600, 400)],
    ]))->toThrow(RuntimeException::class);

    expect($e->fresh()->status)->toBe(ExpenseStatus::Approved)
        ->and(Payment::count())->toBe(0)
        ->and(Storage::disk($disk)->allFiles())->toBe([]);
});
