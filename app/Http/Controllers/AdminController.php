<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $contentsByStatus = ['draft' => 0, 'review' => 0, 'published' => 0, 'scheduled' => 0];
        $latestContents = collect();
        $totalContents = 0;

        if (Schema::hasTable('contents')) {
            $totalContents = DB::table('contents')->count();
            foreach (DB::table('contents')->select('status', DB::raw('count(*) as c'))->groupBy('status')->get() as $row) {
                $contentsByStatus[$row->status] = (int) $row->c;
            }
            $latestContents = DB::table('contents')->orderByDesc('id')->limit(5)->get();
        }

        $pendingComments = Schema::hasTable('comments')
            ? DB::table('comments')->where('status', 'pending')->count()
            : 0;

        $mediaCount = Schema::hasTable('media') ? DB::table('media')->count() : 0;
        $usersCount = DB::table('users')->count();
        $categoriesCount = Schema::hasTable('categories') ? DB::table('categories')->count() : 0;

        $recentComments = Schema::hasTable('comments')
            ? DB::table('comments')->orderByDesc('id')->limit(5)->get()
            : collect();

        return view('admin.dashboard.index', [
            'contentsByStatus' => $contentsByStatus,
            'totalContents' => $totalContents,
            'pendingComments' => $pendingComments,
            'mediaCount' => $mediaCount,
            'usersCount' => $usersCount,
            'categoriesCount' => $categoriesCount,
            'latestContents' => $latestContents,
            'recentComments' => $recentComments,
        ]);
    }
}
