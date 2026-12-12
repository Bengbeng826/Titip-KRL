<?php
namespace App\Http\Controllers;
use App\Models\FoundItem;
use App\Models\LostReport;
use App\Models\Category;
use App\Models\Station;
use App\Models\Claim;
use Illuminate\Http\Request;

class PublicController extends Controller {
    public function landing(Request $request) {
        $stats = ['lost' => LostReport::count(), 'found' => FoundItem::count(), 'returned' => Claim::where('status', 'selesai')->count()];
        $categories = Category::all();
        $stations = Station::all();

        $foundItems = FoundItem::with(['category', 'station'])
            ->where('status', 'tersedia')
            ->when($request->search, function($q) use ($request) { $q->where('item_name', 'like', '%' . $request->search . '%'); })
            ->latest()->get();

        return view('welcome', compact('stats', 'categories', 'stations', 'foundItems'));
    }
}