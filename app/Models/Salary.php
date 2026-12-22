<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salary extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'amount',
        'bonuses',
        'deductions',
        'effective_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'deductions' => 'decimal:2',
            'effective_date' => 'date',
        ];
    }

    /**
     * Eloquent accessor: computed net salary = amount + bonuses - deductions.
     */
    protected function netSalary(): Attribute
    {
        return Attribute::make(
            get: fn () => round(
                (float) $this->amount + (float) $this->bonuses - (float) $this->deductions,
                2
            ),
        );
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
