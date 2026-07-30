<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Review\CreateReviewRequest;
use App\Http\Requests\Panel\Review\UpdateReviewRequest;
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
        return $this->review->indexDash($request);
    }

    public function show($id)
    {
        return $this->review->show($id);
    }

    public function store(CreateReviewRequest $request)
    {
        return $this->review->create($request);
    }

    public function update(UpdateReviewRequest $request, $id)
    {
        return $this->review->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->review->delete($id);
    }
}
