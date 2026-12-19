<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ApiException;
use App\Models\Administrator;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

class RatingService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** One review per delivered order (FR-7.1). */
    public function review(Order $order, Customer $customer, int $rating, ?string $comment): Review
    {
        if ($order->status !== OrderStatus::Delivered) {
            throw new ApiException('ORDER_NOT_DELIVERED');
        }
        if ($order->review()->exists()) {
            throw new ApiException('ALREADY_REVIEWED');
        }

        return DB::transaction(function () use ($order, $customer, $rating, $comment) {
            $review = Review::create([
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'rating' => $rating,
                'comment' => $comment,
            ]);
            $this->recalculate($order->merchant_id);

            return $review;
        });
    }

    public function hide(Review $review, Administrator $admin): void
    {
        DB::transaction(function () use ($review, $admin) {
            $review->update(['is_hidden' => true]);
            $this->recalculate($review->order->merchant_id);
            $this->audit->log($admin, 'review.hidden', $review);
        });
    }

    private function recalculate(int $merchantId): void
    {
        $average = Review::query()->where('is_hidden', false)
            ->whereHas('order', fn ($q) => $q->where('merchant_id', $merchantId))
            ->avg('rating');

        Merchant::whereKey($merchantId)->update(['rating' => $average === null ? null : round((float) $average, 1)]);
    }
}
