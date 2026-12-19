<?php

namespace App\Models;

use App\Casts\Money;
use App\Enums\AccountStatus;
use App\Enums\ConditionGrade;
use App\Enums\PartStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Part extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id', 'category_id', 'name', 'oem_number', 'description',
        'condition_grade', 'price', 'quantity', 'status',
    ];

    protected function casts(): array
    {
        return [
            'condition_grade' => ConditionGrade::class,
            'status' => PartStatus::class,
            'price' => Money::class,
            'quantity' => 'integer',
        ];
    }

    /** Published listings of merchants who may trade (FR-5.2, FR-12.3). */
    public function scopeVisible(Builder $query): void
    {
        $query->where('parts.status', PartStatus::Published->value)
            ->whereHas('merchant', fn (Builder $m) => $m->where('users.status', AccountStatus::Active->value));
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function photos()
    {
        return $this->hasMany(PartPhoto::class);
    }

    public function vehicles()
    {
        return $this->belongsToMany(Vehicle::class, 'compatibilities')->withTimestamps();
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
