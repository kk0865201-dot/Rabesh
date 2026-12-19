<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Models\Part;
use App\Models\Review;
use App\Services\AccountService;
use App\Services\RatingService;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'reviews' ? 'reviews' : 'listings';
        $term = $request->query('q');

        $items = $tab === 'reviews'
            ? Review::with('order.merchant')
                ->when($term, fn ($q) => $q->where('comment', 'like', "%{$term}%"))
                ->latest()->latest('id')->paginate(20)->withQueryString()
            : Part::with(['merchant', 'category', 'photos'])
                ->when($term, fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->when(PartStatus::tryFrom((string) $request->query('status')), fn ($q, $status) => $q->where('status', $status->value))
                ->latest()->latest('id')->paginate(20)->withQueryString();

        return view('admin.moderation', ['tab' => $tab, 'items' => $items, 'statuses' => PartStatus::cases()]);
    }

    public function suspend(Request $request, Part $part, AccountService $accounts)
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']], [], __('panel.attributes'))['reason'];
        $accounts->suspendListing($part, $request->user(), $reason);

        return back()->with('status', __('panel.moderation.listing_suspended'));
    }

    public function reinstate(Request $request, Part $part, AccountService $accounts)
    {
        $accounts->reinstateListing($part, $request->user());

        return back()->with('status', __('panel.moderation.listing_reinstated'));
    }

    public function hide(Request $request, Review $review, RatingService $ratings)
    {
        $request->validate(['reason' => ['required', 'string', 'max:255']], [], __('panel.attributes'));
        $ratings->hide($review, $request->user());

        return back()->with('status', __('panel.moderation.review_hidden'));
    }
}
