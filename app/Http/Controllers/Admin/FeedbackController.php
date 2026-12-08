<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackEntry;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin Master Module 10: Unified Guest Book & Feedback moderation (LSP Use Case hal. 30).
 */
class FeedbackController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List guestbook and feedback entries with type and keyword filters.
     */
    public function index(Request $request): View
    {
        $type = trim((string) $request->query('type', ''));
        $search = trim((string) $request->query('q', ''));

        $query = FeedbackEntry::query()->with('user:id,username,user_code');

        if (in_array($type, [FeedbackEntry::TYPE_GUESTBOOK, FeedbackEntry::TYPE_FEEDBACK], true)) {
            $query->where('type', $type);
        }

        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('author_name', $op, '%'.$search.'%')
                    ->orWhere('message', $op, '%'.$search.'%');
            });
        }

        return view('admin.feedback.index', [
            'entries' => $query->orderByDesc('created_at')->paginate(15)->withQueryString(),
            'activeType' => $type,
            'search' => $search,
        ]);
    }

    /**
     * Remove a moderated guestbook or feedback entry.
     */
    public function destroy(Request $request, FeedbackEntry $feedbackEntry): RedirectResponse
    {
        $old = $feedbackEntry->only(['type', 'author_name', 'rating']);
        $feedbackEntry->delete();

        $this->audit->record('admin_feedback_deleted', $request->user()->id, 'feedback_entry', $feedbackEntry->id, $old, null, $request);

        return redirect()->route('admin.feedback.index')->with('info', __('portal.messages.deleted'));
    }
}
