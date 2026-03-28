<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Services\CourseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function __construct(
        private readonly CourseService $courseService,
    ) {}

    public function index(): View
    {
        return view('courses.index', $this->courseService->buildIndexViewData());
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        return redirect()
            ->back()
            ->with($this->courseService->buildFetchCompletionFlash($request));
    }
}
