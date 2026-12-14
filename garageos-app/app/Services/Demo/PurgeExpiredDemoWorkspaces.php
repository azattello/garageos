<?php

namespace App\Services\Demo;

use App\Models\ActivityLog;
use App\Models\OrderPhoto;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PurgeExpiredDemoWorkspaces
{
    public function handle(): int
    {
        $purged = 0;

        Organization::query()
            ->whereNotNull('demo_expires_at')
            ->where('demo_expires_at', '<=', now())
            ->chunkById(50, function ($organizations) use (&$purged): void {
                foreach ($organizations as $organization) {
                    $this->purge($organization);
                    $purged++;
                }
            });

        return $purged;
    }

    private function purge(Organization $organization): void
    {
        $photos = OrderPhoto::query()
            ->where('organization_id', $organization->id)
            ->get(['path', 'storage_disk']);

        foreach ($photos as $photo) {
            $disk = Storage::disk($photo->storage_disk);
            if ($disk->exists($photo->path) && ! $disk->delete($photo->path)) {
                throw new RuntimeException("Unable to delete expired demo photo [{$photo->path}].");
            }
        }

        $userIds = User::query()
            ->where('organization_id', $organization->id)
            ->pluck('id');
        $emails = User::query()
            ->whereIn('id', $userIds)
            ->pluck('email');

        DB::transaction(function () use ($organization, $userIds, $emails): void {
            ActivityLog::query()->where('organization_id', $organization->id)->delete();
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
            DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();

            $organization->delete();
            User::query()->whereIn('id', $userIds)->delete();
        });
    }
}
