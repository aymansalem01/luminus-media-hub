<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\View\View;

/**
 * The public landing page.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $countsByCategory = Course::query()
            ->published()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('academy.home', [
            'featuredCourses' => Course::published()->latest()->limit(6)->get(),
            'categories' => Course::categories(),
            'countsByCategory' => $countsByCategory,
            'publishedCount' => (int) $countsByCategory->sum(),
        ]);
    }
}
