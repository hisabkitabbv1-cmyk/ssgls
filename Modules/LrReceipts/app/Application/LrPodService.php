<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use App\Support\Media\SafeFileName;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Proof of delivery filed against one LR receipt. A consignment has its own
 * POD, so a lorry carrying several LRs has one per LR.
 */
final class LrPodService
{
    public const COLLECTION = 'proof_of_delivery';

    public function attach(Invoice $lr, UploadedFile $file): Media
    {
        return $lr->addMedia($file)
            ->usingFileName(SafeFileName::from($file->getClientOriginalName()))
            ->toMediaCollection(self::COLLECTION);
    }

    /**
     * The POD with this id on the LR, or null when it is not one of its files.
     */
    public function find(Invoice $lr, int $mediaId): ?Media
    {
        return $lr->getMedia(self::COLLECTION)->firstWhere('id', $mediaId);
    }
}
