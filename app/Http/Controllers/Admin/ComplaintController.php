<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveComplaintRequest;
use App\Models\Complaint;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ComplaintController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()->can('tangani-komplain'), 403);

        return view('admin.complaints', [
            'complaints' => Complaint::query()
                ->with(['order', 'reporter', 'resolver'])
                ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'in_review' THEN 1 ELSE 2 END")
                ->latest('id')
                ->get(),
        ]);
    }

    public function update(ResolveComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        $status = ComplaintStatus::from($request->validated('status'));
        $final = $status !== ComplaintStatus::InReview;

        $complaint->update([
            'status' => $status,
            'resolution_note' => $request->validated('resolution_note'),
            'resolved_by' => $final ? $request->user()->id : null,
            'resolved_at' => $final ? now() : null,
        ]);

        return back()->with('status', 'Komplain diperbarui.');
    }
}
