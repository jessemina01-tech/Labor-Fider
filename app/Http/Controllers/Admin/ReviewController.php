<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

/** Admin: monitor reviews and ratings, remove abusive reviews. */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $rating = $request->query('rating');
        $reviews = Review::with(['customer', 'worker.user'])
            ->when(in_array($rating, ['1', '2', '3', '4', '5'], true), fn ($q) => $q->where('rating', (int) $rating))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.reviews', compact('reviews', 'rating'));
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', __('Review removed.'));
    }
}
