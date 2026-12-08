<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Api\V1\Admin\SearchController as ApiSearch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = (string) $request->query('q', '');
        $results = ApiSearch::run($q);

        // a single student hit opens the student page directly
        if (count($results['students']) === 1 && count($results['payments']) === 0) {
            return redirect()->route('admin.students.show', $results['students']->first()['uuid']);
        }

        return view('admin.search', ['q' => $q, 'results' => $results]);
    }
}
