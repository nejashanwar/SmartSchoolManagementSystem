<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class CodeGenerator
{
    public function generate(
        Model $model,
        string $column,
        string $prefix,
        int $padding = 4,
        string $separator = '-',
        ?int $maxNumber = null,
    ): string {
        if (! preg_match('/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', $prefix)) {
            throw new InvalidArgumentException('Invalid code prefix.');
        }

        if (! Schema::hasColumn($model->getTable(), $column)) {
            throw new InvalidArgumentException('The requested code column does not exist.');
        }

        return DB::transaction(function () use (
            $model,
            $column,
            $prefix,
            $padding,
            $separator,
            $maxNumber,
        ): string {
            $now = now();

            DB::table('code_sequences')->insertOrIgnore([
                'prefix' => $prefix,
                'next_number' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = DB::table('code_sequences')
                ->where('prefix', $prefix)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new \RuntimeException('Could not initialize the code sequence.');
            }

            $number = (int) $sequence->next_number;

            do {
                if ($maxNumber !== null && $number > $maxNumber) {
                    throw new \RuntimeException(
                        "The code range for prefix {$prefix} has been exhausted."
                    );
                }

                $candidate = $prefix . $separator . str_pad(
                    (string) $number,
                    $padding,
                    '0',
                    STR_PAD_LEFT,
                );

                $number++;
            } while ($model->newQuery()->where($column, $candidate)->exists());

            DB::table('code_sequences')
                ->where('prefix', $prefix)
                ->update([
                    'next_number' => $number,
                    'updated_at' => now(),
                ]);

            return $candidate;
        }, attempts: 5);
    }
}
