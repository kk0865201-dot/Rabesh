<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Stub until Phase 5: notifications are only written to the log.
 * Messages are already built in the recipient's language and sent after commit.
 */
class NotificationService
{
    public function send(User $user, string $key, array $replace = []): void
    {
        $text = __('notifications.'.$key, $replace, $user->locale);

        DB::afterCommit(fn () => Log::info("Notify user {$user->id}: {$text}"));
    }

    public function orderStatusChanged(Order $order): void
    {
        $this->send($order->customer, 'order_status', [
            'number' => $order->order_number,
            'status' => $order->status->label($order->customer->locale),
        ]);
    }

    public function orderPlaced(Order $order): void
    {
        $this->send($order->merchant, 'order_placed', ['number' => $order->order_number]);
    }

    public function newMessage(Consultation $consultation, Message $message): void
    {
        $recipient = $message->sender_id === $consultation->customer_id
            ? $consultation->merchant
            : $consultation->customer;

        $this->send($recipient, 'new_message');
    }
}
