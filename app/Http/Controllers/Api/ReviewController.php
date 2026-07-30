<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\Eloquents\ReviewEloquent;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    protected $review;

    public function __construct(ReviewEloquent $review)
    {
        $this->review = $review;
    }

    public function index(Request $request)
    {
        return $this->review->index($request);
    }
}
