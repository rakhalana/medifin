<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\FeedbackEntry;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Unified Guest Book (for Visitors) and Feedback with optional 1-5 rating (for logged-in Buyers).
 */
class GuestbookController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List guestbook and feedback entries with optional type filter.
     */
    public function index(Request $request): View
    {
        $type = trim((string) $request->query('type', ''));

        $entries = FeedbackEntry::query()
            ->when(
                in_array($type, [FeedbackEntry::TYPE_GUESTBOOK, FeedbackEntry::TYPE_FEEDBACK], true),
                fn ($q) => $q->where('type', $type)
            )
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('storefront.guestbook', [
            'entries' => $entries,
            'activeType' => $type,
        ]);
    }

    /**
     * Persist a rate-limited guestbook message (visitor) or rated feedback (authenticated user).
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $throttleKey = 'guestbook:'.($user?->id ? 'u:'.$user->id : 'ip:'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withInput()->with('warning', __('app.guestbook.throttled'));
        }

        $isAuthenticated = $user !== null;

        $validated = $request->validate([
            'author_name' => $isAuthenticated ? ['nullable', 'string', 'max:120'] : ['required', 'string', 'min:2', 'max:120'],
            'author_email' => ['nullable', 'email', 'max:160'],
            'rating' => $isAuthenticated ? ['nullable', 'integer', 'min:1', 'max:5'] : ['prohibited'],
            'message' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $entry = FeedbackEntry::query()->create([
            'user_id' => $user?->id,
            'type' => $isAuthenticated ? FeedbackEntry::TYPE_FEEDBACK : FeedbackEntry::TYPE_GUESTBOOK,
            'author_name' => $isAuthenticated ? $user->name : trim((string) $validated['author_name']),
            'author_email' => $isAuthenticated ? $user->email : (filled($validated['author_email'] ?? null) ? trim((string) $validated['author_email']) : null),
            'rating' => $isAuthenticated && filled($validated['rating'] ?? null) ? (int) $validated['rating'] : null,
            'message' => trim($validated['message']),
        ]);

        RateLimiter::hit($throttleKey, 3600);

        $this->audit->record(
            action: 'feedback_submitted',
            actorUserId: $user?->id,
            entityType: 'feedback_entry',
            entityId: $entry->id,
            newValues: ['type' => $entry->type, 'rating' => $entry->rating],
            request: $request,
        );

        return redirect()->route('guestbook.index')
            ->with('success', __('app.guestbook.submitted'));
    }
}
