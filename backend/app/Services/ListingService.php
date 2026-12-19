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

    /** @param  list<int>  $removePhotoIds  photos of this part to delete */
    public function update(Part $part, array $data, array $vehicleIds, array $newPhotos = [], array $removePhotoIds = []): Part
    {
        $this->assertEditable($part);
        $removed = $part->photos()->whereKey($removePhotoIds)->get();
        $this->checkCounts($part->photos()->count() - $removed->count() + count($newPhotos), $vehicleIds);

        DB::transaction(function () use ($part, $data, $vehicleIds, $newPhotos, $removed) {
            $part->update($data);
            $removed->each->delete();
            $this->addPhotos($part, $newPhotos);
            $part->vehicles()->sync($vehicleIds);
        });
        // Files go only after the database agreed.
        $removed->each(fn ($photo) => $this->images->delete($photo->file_path));

        return $part;
    }

    public function withdraw(Part $part): void
    {
        $this->assertEditable($part);
        $part->update(['status' => PartStatus::Withdrawn]);
    }

    private function assertEditable(Part $part): void
    {
        // Only the Administrator brings a suspended listing back (FR-12.3).
        if ($part->status === PartStatus::Suspended) {
            throw new ApiException('LISTING_SUSPENDED');
        }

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
