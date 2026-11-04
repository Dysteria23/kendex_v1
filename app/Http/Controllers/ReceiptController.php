<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Entrega comprobantes solo a quien puede ver la solicitud. */
class ReceiptController extends Controller
{
    public function __invoke(Expense $expense, int $index)
    {
        Gate::authorize('view', $expense);

        return $this->deliver($expense->receipts()[$index] ?? abort(404));
    }

    /** Comprobante de pago que adjuntó Finanzas. */
    public function payment(Expense $expense, int $index)
    {
        Gate::authorize('view', $expense);

        $payment = $expense->payment ?? abort(404);

        return $this->deliver($payment->evidence()[$index] ?? abort(404));
    }

    protected function deliver(array $receipt)
    {
        $disk = Storage::disk(config('kendex.receipts.disk'));

        abort_unless($disk->exists($receipt['path']), 404);

        return $disk->response($receipt['path'], $receipt['name'], [
            'Content-Type' => $receipt['mime'],
            'Content-Disposition' => 'inline; filename="' . $receipt['name'] . '"',
        ]);
    }
}
