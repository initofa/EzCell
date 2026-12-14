<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, ServiceOrder $order): RedirectResponse
    {
        Gate::authorize('review', $order);

        $order->load('warranty');
        $warranty = $order->warranty;
        abort_if($warranty === null, 404);

        if ($warranty->reviewed_at !== null) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk pesanan ini.');
        }

        $warranty->forceFill([
            'rating' => $request->validated('rating'),
            'review_text' => $request->validated('review_text'),
            'reviewed_at' => now(),
        ])->save();

        return back()->with('status', 'Terima kasih atas ulasan Anda.');
    }
}
