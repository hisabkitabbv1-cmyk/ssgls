<?php

namespace Modules\LrReceipts\Application;

use App\Platform\Audit\Application\AuditRecorder;
use Modules\LrReceipts\Models\Trip;
use Modules\LrReceipts\Models\TripExpense;

class TripExpenseService
{
    public function __construct(private readonly AuditRecorder $audit) {}

    public function create(Trip $trip, array $data, ?int $actorId): TripExpense
    {
        $expense = $trip->expenses()->create([
            ...$data,
            'company_id' => $trip->company_id,
            'created_by' => $actorId,
        ]);
        $this->audit->action($trip, 'trip_expense_recorded', [], [
            'expense_id' => $expense->id,
            'category' => $expense->category,
        ], 'transport');

        return $expense;
    }
}
