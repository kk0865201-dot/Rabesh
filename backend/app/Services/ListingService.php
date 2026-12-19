<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Exceptions\ApiException;
use App\Models\Merchant;
use App\Models\Part;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** A merchant's listings (UC-09). The web panel of Phase 3 calls this. */
class ListingService
{
    public function __construct(private readonly ImageStorage $images) {}

    /**
     * @param  list<UploadedFile>  $photos  at least one, at most eight (FR-9.2)
     * @param  list<int>  $vehicleIds  compatible vehicles (FR-9.3)
     */
    public function create(Merchant $merchant, array $data, array $photos, array $vehicleIds): Part
    {
        if (! $merchant->isActive()) {
            throw new ApiException('ACCOUNT_PENDING', 403);
        }
        $this->checkCounts(count($photos), $vehicleIds);

        return DB::transaction(function () use ($merchant, $data, $photos, $vehicleIds) {
            $part = $merchant->parts()->create([...$data, 'status' => PartStatus::Published]);
            $this->addPhotos($part, $photos);
            $part->vehicles()->sync($vehicleIds);

            return $part;
        });
    }

    public function update(Part $part, array $data, array $vehicleIds, array $newPhotos = []): Part
    {
        $this->assertNotInOpenOrder($part);
        $this->checkCounts($part->photos()->count() + count($newPhotos), $vehicleIds);

        return DB::transaction(function () use ($part, $data, $vehicleIds, $newPhotos) {
            $part->update($data);
            $this->addPhotos($part, $newPhotos);
            $part->vehicles()->sync($vehicleIds);

            return $part;
        });
    }

    public function withdraw(Part $part): void
    {
        $this->assertNotInOpenOrder($part);
        $part->update(['status' => PartStatus::Withdrawn]);
    }

    private function assertNotInOpenOrder(Part $part): void
    {
        $open = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::open());

        if ($part->orderItems()->whereHas('order', fn ($q) => $q->whereIn('status', $open))->exists()) {
            throw new ApiException('PART_IN_OPEN_ORDER');
        }
    }

    private function checkCounts(int $photos, array $vehicleIds): void
    {
        if ($photos < 1) {
            throw new ApiException('PHOTO_REQUIRED');
        }
        if ($photos > config('rabesh.max_photos_per_part')) {
            throw new ApiException('TOO_MANY_PHOTOS', 422, ['max' => config('rabesh.max_photos_per_part')]);
        }
        if ($vehicleIds === []) {
            throw new ApiException('VEHICLE_REQUIRED');
        }
    }

    private function addPhotos(Part $part, array $photos): void
    {
        foreach ($photos as $photo) {
            $part->photos()->create(['file_path' => $this->images->store($photo, 'parts')]);
        }
    }
}
