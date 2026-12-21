<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Services;

use App\Domain\Academics\Models\Student;
use App\Domain\Commerce\Models\WalletTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class WalletService
{
    public function credit(Student $student, int $amount, string $source, ?string $reference = null, ?User $actor = null, ?string $note = null): WalletTransaction
    {
        return $this->apply($student, 'credit', $amount, $source, $reference, $actor, $note);
    }

    public function debit(Student $student, int $amount, string $source, ?string $reference = null, ?User $actor = null, ?string $note = null): WalletTransaction
    {
        return $this->apply($student, 'debit', $amount, $source, $reference, $actor, $note);
    }

    private function apply(Student $student, string $type, int $amount, string $source, ?string $reference, ?User $actor, ?string $note): WalletTransaction
    {
        return DB::transaction(function () use ($student, $type, $amount, $source, $reference, $actor, $note): WalletTransaction {
            $locked = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            $balance = $locked->wallet_balance_cents + ($type === 'credit' ? $amount : -$amount);

            if ($balance < 0) {
                throw new HttpException(402, 'Insufficient wallet balance.');
            }

            $locked->update(['wallet_balance_cents' => $balance]);
            $student->wallet_balance_cents = $balance;

            return WalletTransaction::create([
                'student_id' => $locked->id,
                'type' => $type,
                'amount_cents' => $amount,
                'balance_after_cents' => $balance,
                'source' => $source,
                'reference_id' => $reference,
                'note' => $note,
                'created_by' => $actor?->id,
                'created_at' => now(),
            ]);
        });
    }
}
