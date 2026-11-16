<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Modération des avis clients : seuls les avis validés ici sont publiés sur le site. */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists($request->query('statut'), ProductReview::STATUSES) ? $request->query('statut') : ProductReview::STATUS_PENDING;

        return view('admin.pages.reviews.index', [
            'title' => 'Avis clients',
            'status' => $status,
            'counts' => ProductReview::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'reviews' => ProductReview::with('product', 'user')->where('status', $status)->latest()->paginate(15)->withQueryString(),
        ]);
    }

    public function approve(ProductReview $review, ReviewService $service)
    {
        $service->moderate($review, ProductReview::STATUS_APPROVED, Auth::id());

        return redirect()->back()->with('success', 'Avis publié.');
    }

    public function reject(ProductReview $review, ReviewService $service)
    {
        $service->moderate($review, ProductReview::STATUS_REJECTED, Auth::id());

        return redirect()->back()->with('success', 'Avis rejeté : il ne sera pas affiché sur le site.');
    }
}
