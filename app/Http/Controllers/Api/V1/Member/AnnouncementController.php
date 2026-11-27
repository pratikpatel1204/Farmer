<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\NotificationMaster;
use App\Support\ApiData;
use Illuminate\Http\Request;

/**
 * Admin ke Notification Master se bane announcements (sab members ke liye same, read/unread nahi hota).
 * Sirf Active wale aate hain. Pinned (default) hamesha sabse upar.
 */
class AnnouncementController extends ApiController
{
    /** GET /me/announcements?page=&per_page= */
    public function index(Request $request)
    {
        $page = NotificationMaster::forMembers()
            ->paginate($this->perPage($request, 15, 50))
            ->withQueryString();

        return $this->paginated($page, fn ($a) => ApiData::announcement($a), [
            'pinned' => ApiData::announcement(NotificationMaster::pinned()),
        ]);
    }

    /** GET /me/announcements/pinned  (koi pinned nahi to data = null) */
    public function pinned()
    {
        return $this->ok(ApiData::announcement(NotificationMaster::pinned()));
    }

    /** GET /me/announcements/{id} */
    public function show(int $id)
    {
        $announcement = NotificationMaster::active()->find($id);

        return $announcement
            ? $this->ok(ApiData::announcement($announcement))
            : $this->fail('Announcement not found.', 404);
    }
}
