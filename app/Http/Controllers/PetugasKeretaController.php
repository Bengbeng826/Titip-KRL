<?php
namespace App\Http\Controllers;
use App\Models\FoundItem;
use App\Models\LostReport;
use App\Models\Category;
use App\Models\Station;
use App\Models\StorageLocation;
use App\Http\Requests\StoreFoundItemRequest;
use App\Helpers\ActivityLogger;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class PetugasKeretaController extends Controller {
    public function index() {
        return view('petugas_kereta.index', [
            'items' => FoundItem::with(['category', 'station'])->latest()->get(),
            'categories' => Category::all(),
            'stations' => Station::all(),
            'locations' => StorageLocation::all(),
            'lostReports' => LostReport::with(['user', 'category', 'station'])->latest()->get(),
        ]);
    }

    public function create() {
        return view('petugas_kereta.create', [
            'categories' => Category::all(),
            'stations' => Station::all(),
            'locations' => StorageLocation::all()
        ]);
    }

    public function store(StoreFoundItemRequest $request) {
        $validated = $request->validated();

        // Handle optional image upload safely
        if ($request->hasFile('image')) {
            $filename = Str::uuid() . '.' . $request->image->extension();
            $request->image->storeAs('found_items', $filename, 'public');
            $validated['image'] = 'found_items/' . $filename;
        } else {
            $validated['image'] = null;
        }

        $validated['user_id'] = Auth::id();

        $item = FoundItem::create($validated);
        ActivityLogger::log('input temuan', 'Barang baru ditemukan: ' . $item->item_name);

        // Notify users with matching lost reports
        $matches = LostReport::where('status', 'pending')
            ->where('category_id', $item->category_id)
            ->where('station_id', $item->station_id)
            ->where('item_name', 'LIKE', '%' . $item->item_name . '%')
            ->get();

        foreach ($matches as $m) {
            if ($m->user) {
                $m->user->notify(new SystemNotification(
                    'Kabar Baik',
                    'Barang mirip kepunyaan Anda terdeteksi di stasiun ' . ($item->station->name ?? 'yang tidak diketahui')
                ));
            }
        }

        return redirect()->route('petugas-kereta.index')->with('success', 'Data barang temuan "' . $item->item_name . '" berhasil disimpan.');
    }

    public function lostReports() {
        return view('petugas_kereta.laporan', [
            'lostReports' => LostReport::with(['user', 'category', 'station'])->latest()->get(),
            'categories' => Category::all(),
            'stations' => Station::all(),
        ]);
    }

    public function updateLostReport(Request $request, LostReport $lostReport) {
        $validated = $request->validate([
            'item_name'   => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'station_id'  => 'required|exists:stations,id',
            'lost_date'   => 'required|date',
            'status'      => 'required|in:pending,ditemukan,selesai',
        ]);

        $lostReport->update($validated);
        ActivityLogger::log('update laporan', 'Laporan kehilangan diperbarui: ' . $lostReport->item_name);

        return redirect()->back()->with('success', 'Laporan kehilangan berhasil diperbarui.');
    }
}