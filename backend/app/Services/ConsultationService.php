<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Exceptions\ApiException;
use App\Models\Consultation;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Message;
use App\Models\Part;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class ConsultationService
{
    public function __construct(
        private readonly ImageStorage $images,
        private readonly NotificationService $notifications,
    ) {}

    /** Opened from a part or from a store (FR-3.1). Reuses an existing conversation. */
    public function open(Customer $customer, ?int $partId, ?int $merchantId): Consultation
    {
        if ($partId) {
            $merchantId = Part::query()->visible()->findOrFail($partId)->merchant_id;
        }
        $merchant = Merchant::where('status', AccountStatus::Active->value)->findOrFail($merchantId);

        return Consultation::firstOrCreate([
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'part_id' => $partId,
        ]);
    }

    public function send(Consultation $consultation, User $sender, ?string $body, ?UploadedFile $photo): Message
    {
        if (blank($body) && ! $photo) {
            throw new ApiException('EMPTY_MESSAGE');
        }

        $message = $consultation->messages()->create([
            'sender_id' => $sender->id,
            'body' => $body,
            'photo_path' => $photo ? $this->images->store($photo, 'messages') : null,
        ]);
        $consultation->touch();
        $this->notifications->newMessage($consultation, $message);

        return $message->refresh();
    }

    public function markRead(Consultation $consultation, User $reader): void
    {
        $consultation->messages()->where('sender_id', '!=', $reader->id)
            ->where('is_read', false)->update(['is_read' => true]);
    }
}
