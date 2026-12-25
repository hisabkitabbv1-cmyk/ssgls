<?php

namespace Modules\LrReceipts\Application;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use App\Support\Media\SafeFileName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\LrReceipts\Events\LrPodSubmitted;
use Modules\LrReceipts\Listeners\SynchronizeDispatchRecords;
use Modules\LrReceipts\Models\LrPodReview;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** The single proof of delivery file and its review state for one LR. */
final class LrPodService
{
    public const COLLECTION = 'proof_of_delivery';

    public function __construct(private readonly AuditRecorder $audit) {}

    public function attachStaff(Invoice $lr, UploadedFile $file, int $uploaderId): Media
    {
        return $this->attach($lr, $file, LrPodReview::SOURCE_STAFF, $uploaderId);
    }

    public function attachCustomer(Invoice $lr, UploadedFile $file, int $uploaderId): Media
    {
        return $this->attach($lr, $file, LrPodReview::SOURCE_CUSTOMER, $uploaderId);
    }

    private function attach(Invoice $lr, UploadedFile $file, string $source, int $uploaderId): Media
    {
        return DB::transaction(function () use ($lr, $file, $source, $uploaderId): Media {
            $lr = Invoice::query()->whereKey($lr->id)->lockForUpdate()->firstOrFail();
            $previousFiles = $lr->getMedia(self::COLLECTION);
            $previousStatus = LrPodReview::query()
                ->whereIn('media_id', $previousFiles->modelKeys())
                ->value('status') ?? ($previousFiles->isNotEmpty() ? LrPodReview::STATUS_APPROVED : null);

            $media = $lr->addMedia($file)
                ->usingFileName(SafeFileName::from($file->getClientOriginalName()))
                ->toMediaCollection(self::COLLECTION);
            $approved = $source === LrPodReview::SOURCE_STAFF;

            LrPodReview::query()->create([
                'company_id' => $lr->company_id,
                'invoice_id' => $lr->id,
                'media_id' => $media->id,
                'status' => $approved ? LrPodReview::STATUS_APPROVED : LrPodReview::STATUS_PENDING,
                'source' => $source,
                'uploaded_by' => $uploaderId,
                'reviewed_by' => $approved ? $uploaderId : null,
                'reviewed_at' => $approved ? now() : null,
            ]);

            foreach ($previousFiles as $previousFile) {
                LrPodReview::query()->where('media_id', $previousFile->id)->delete();
                $previousFile->delete();
            }

            $this->audit->action($lr, 'pod_submitted', [
                $this->audit->change('pod_status', $previousStatus, $approved ? 'APPROVED' : 'PENDING'),
            ], [
                'media_id' => (int) $media->id,
                'file_name' => $media->file_name,
                'upload_source' => $source,
                'replaced_media_ids' => $previousFiles->modelKeys(),
            ]);

            if (! $approved) {
                DB::afterCommit(fn () => LrPodSubmitted::dispatch((int) $lr->id, (int) $lr->company_id, (int) $media->id));
            }

            return $media;
        });
    }

    public function find(Invoice $lr, int $mediaId): ?Media
    {
        return $lr->getMedia(self::COLLECTION)->firstWhere('id', $mediaId);
    }

    public function review(Invoice $lr, int $mediaId, string $status, int $reviewerId, ?string $reason): Media
    {
        $media = $this->find($lr, $mediaId);
        abort_if($media === null, 404);
        abort_unless(in_array($status, [LrPodReview::STATUS_APPROVED, LrPodReview::STATUS_REJECTED], true), 422);

        DB::transaction(function () use ($lr, $media, $status, $reviewerId, $reason): void {
            $review = LrPodReview::query()->firstOrNew(['media_id' => $media->id]);
            $previousStatus = $review->status ?? LrPodReview::STATUS_APPROVED;
            $review->fill([
                'company_id' => $lr->company_id,
                'invoice_id' => $lr->id,
                'status' => $status,
                'source' => $review->source ?: LrPodReview::SOURCE_LEGACY,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'rejection_reason' => $status === LrPodReview::STATUS_REJECTED ? $reason : null,
            ])->save();

            $this->audit->action($lr, $status === LrPodReview::STATUS_APPROVED ? 'pod_approved' : 'pod_rejected', [
                $this->audit->change('pod_status', $previousStatus, $status),
            ], [
                'media_id' => (int) $media->id,
                'file_name' => $media->file_name,
                'rejection_reason' => $status === LrPodReview::STATUS_REJECTED ? $reason : null,
            ]);
        });

        app(SynchronizeDispatchRecords::class)->synchronizeNow(
            (int) $lr->company_id, [(int) $lr->id], 'pod.reviewed',
        );

        return $media;
    }

    public function remove(Invoice $lr, int $mediaId): void
    {
        $media = $this->find($lr, $mediaId);
        abort_if($media === null, 404);

        DB::transaction(function () use ($lr, $media): void {
            LrPodReview::query()->where('media_id', $media->id)->delete();
            $media->delete();
            $this->audit->action($lr, 'pod_removed', [], [
                'media_id' => (int) $media->id,
                'file_name' => $media->file_name,
            ]);
        });
    }

    /** @return list<array<string, mixed>> */
    public function files(Invoice $lr): array
    {
        $files = $lr->getMedia(self::COLLECTION);
        $reviews = LrPodReview::query()
            ->where('invoice_id', $lr->id)
            ->whereIn('media_id', $files->modelKeys())
            ->get()->keyBy('media_id');

        return $files->map(fn (Media $media): array => $this->present($media, $reviews->get($media->id)))
            ->values()->all();
    }

    /** @return array<string, mixed> */
    public function present(Media $media, ?LrPodReview $review = null): array
    {
        $review ??= LrPodReview::query()->where('media_id', $media->id)->first();

        return [
            'id' => $media->id,
            'name' => $media->file_name,
            'url' => "/api/v1/invoices/{$media->model_id}/pod/{$media->id}",
            'status' => $review?->status ?? LrPodReview::STATUS_APPROVED,
            'source' => $review?->source ?? LrPodReview::SOURCE_LEGACY,
            'reviewed_by' => $review?->reviewed_by,
            'reviewed_at' => $review?->reviewed_at?->toISOString(),
            'rejection_reason' => $review?->rejection_reason,
        ];
    }

    /**
     * Files with no review row predate review tracking and remain approved.
     *
     * @param  list<int>  $lrIds
     * @return array{approved: list<int>, pending: list<int>}
     */
    public function reviewStates(array $lrIds): array
    {
        if ($lrIds === []) {
            return ['approved' => [], 'pending' => []];
        }

        $rows = Media::query()
            ->leftJoin('lr_pod_reviews', 'lr_pod_reviews.media_id', '=', 'media.id')
            ->where('media.model_type', (new Invoice)->getMorphClass())
            ->whereIn('media.model_id', $lrIds)
            ->where('media.collection_name', self::COLLECTION)
            ->get(['media.model_id', 'lr_pod_reviews.status']);
        $approved = [];
        $pending = [];

        foreach ($rows as $row) {
            if ($row->status === LrPodReview::STATUS_PENDING) {
                $pending[] = (int) $row->model_id;
            }
            if ($row->status === null || $row->status === LrPodReview::STATUS_APPROVED) {
                $approved[] = (int) $row->model_id;
            }
        }

        return [
            'approved' => array_values(array_unique($approved)),
            'pending' => array_values(array_unique($pending)),
        ];
    }
}
