<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreAnnouncementRequest;
use App\Http\Resources\V1\AnnouncementResource;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use App\Support\SchoolContext;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(private AnnouncementService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Announcement::with('section')
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('published_at');

        if ($user->hasPermissionTo('announcement.manage')) {
            // Managers see all school announcements (incl. drafts)
            if ($request->boolean('include_drafts')) {
                $query = Announcement::with('section')->orderByDesc('created_at');
            }
        } else {
            $query->where('school_id', $user->school_id);
        }

        $announcements = $query->paginate(20);

        // Filter for regular users
        if (!$user->hasPermissionTo('announcement.manage')) {
            $announcements->setCollection(
                $announcements->getCollection()->filter(fn ($a) => $a->isVisibleTo($user))->values()
            );
        }

        return AnnouncementResource::collection($announcements);
    }

    public function show(string $id, Request $request)
    {
        $a = Announcement::with(['section', 'publisher'])->findOrFail($id);
        $this->authorize('view', $a);

        return new AnnouncementResource($a);
    }

    public function store(StoreAnnouncementRequest $request)
    {
        $this->authorize('create', Announcement::class);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $a = Announcement::create([
            'school_id' => $school->id,
            'title' => $request->input('title'),
            'body' => $request->input('body'),
            'audience' => $request->input('audience'),
            'target_role' => $request->input('target_role'),
            'target_section_id' => $request->input('target_section_id'),
            'expires_at' => $request->input('expires_at'),
            'is_active' => true,
            'published_by' => $request->user()->id,
        ]);

        if ($request->boolean('publish_now', true)) {
            $a = $this->service->publish($a);
        }

        return new AnnouncementResource($a->load('section'));
    }

    public function update(string $id, StoreAnnouncementRequest $request)
    {
        $a = Announcement::findOrFail($id);
        $this->authorize('update', $a);
        $a->update($request->safe()->only([
            'title', 'body', 'audience', 'target_role', 'target_section_id', 'expires_at',
        ]));
        return new AnnouncementResource($a->fresh('section'));
    }

    public function destroy(string $id)
    {
        $a = Announcement::findOrFail($id);
        $this->authorize('delete', $a);
        $a->delete();
        return response()->noContent();
    }

    public function markRead(string $id, Request $request)
    {
        $a = Announcement::findOrFail($id);
        abort_unless($a->isVisibleTo($request->user()), 403);
        $this->service->markRead($a, $request->user()->id);
        return response()->noContent();
    }
}
