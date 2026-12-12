<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\LostReport;
use App\Models\FoundItem;
use App\Models\Claim;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller {
    public function dashboard() {
        $counts = [
            'users' => User::count(),
            'lost' => LostReport::count(),
            'found' => FoundItem::count(),
            'returned' => Claim::where('status', 'selesai')->count()
        ];

        // Use lost_date instead of created_at for more accurate monthly loss data
        $monthlyData = LostReport::select(
                DB::raw('MONTH(lost_date) as month'),
                DB::raw('count(*) as count')
            )
            ->whereYear('lost_date', 2026)
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();

        $chartData = [];
        for ($i = 1; $i <= 12; $i++) {
            $chartData[] = $monthlyData[$i] ?? 0;
        }

        return view('admin.dashboard', compact('counts', 'chartData'));
    }

    public function users() {
        return view('admin.users', ['users' => User::latest()->get()]);
    }

    public function storeUser(Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['admin', 'customer', 'petugas_kereta', 'petugas_stasiun'])],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->back()->with('success', 'User baru "' . $validated['name'] . '" berhasil didaftarkan.');
    }

    public function updateUser(Request $request, User $user) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone_number' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(['admin', 'customer', 'petugas_kereta', 'petugas_stasiun'])],
        ]);

        $user->update($validated);

        return redirect()->back()->with('success', 'Data user "' . $user->name . '" berhasil diperbarui.');
    }

    public function destroyUser(User $user) {
        // Prevent admin from deleting their own account
        if (Auth::id() === $user->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->back()->with('success', 'User "' . $userName . '" berhasil dihapus dari sistem.');
    }

    public function resetPassword(User $user) {
        $user->update(['password' => Hash::make('password123')]);

        return redirect()->back()->with('success', 'Password user "' . $user->name . '" berhasil direset ke: password123');
    }

    public function reports(Request $request) {
        $tab = $request->get('tab', 'lost');

        $lostReports = LostReport::with(['user', 'category', 'station'])->latest()->get();
        $foundItems = FoundItem::with(['category', 'station'])->latest()->get();
        $claims = Claim::with(['user', 'foundItem', 'handover.user'])->latest()->get();
        $categories = \App\Models\Category::all();
        $stations = \App\Models\Station::all();
        $storageLocations = \App\Models\StorageLocation::all();
        $users = User::where('role', 'customer')->latest()->get();

        return view('admin.reports', compact('tab', 'lostReports', 'foundItems', 'claims', 'categories', 'stations', 'storageLocations', 'users'));
    }

    public function storeLostReport(Request $request) {
        $validated = $request->validate([
            'user_id'     => 'required|exists:users,id',
            'category_id' => 'required|exists:categories,id',
            'station_id'  => 'required|exists:stations,id',
            'item_name'   => 'required|string|max:255',
            'description' => 'required|string',
            'lost_date'   => 'required|date|before_or_equal:today',
            'image'       => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $filename = \Illuminate\Support\Str::uuid() . '.' . $request->image->extension();
            $request->image->storeAs('lost_reports', $filename, 'public');
            $validated['image'] = 'lost_reports/' . $filename;
        }
        LostReport::create($validated);
        return redirect()->route('admin.reports', ['tab' => 'lost'])->with('success', 'Laporan kehilangan berhasil ditambahkan.');
    }

    public function storeFoundItem(Request $request) {
        $validated = $request->validate([
            'category_id'         => 'required|exists:categories,id',
            'station_id'          => 'required|exists:stations,id',
            'storage_location_id' => 'required|exists:storage_locations,id',
            'item_name'           => 'required|string|max:255',
            'description'         => 'required|string',
            'found_date'          => 'required|date|before_or_equal:today',
            'image'               => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $filename = \Illuminate\Support\Str::uuid() . '.' . $request->image->extension();
            $request->image->storeAs('found_items', $filename, 'public');
            $validated['image'] = 'found_items/' . $filename;
        }
        $validated['user_id'] = Auth::id();
        FoundItem::create($validated);
        return redirect()->route('admin.reports', ['tab' => 'found'])->with('success', 'Barang temuan berhasil ditambahkan.');
    }

    public function logs() {
        return view('admin.logs', ['logs' => ActivityLog::with('user')->latest()->get()]);
    }


    // ===================== KATEGORI =====================
    public function categories() {
        return view('admin.categories', ['categories' => \App\Models\Category::latest()->get()]);
    }

    public function storeCategory(Request $request) {
        $validated = $request->validate(['name' => 'required|string|max:255|unique:categories,name']);
        \App\Models\Category::create(['name' => $validated['name'], 'slug' => \Illuminate\Support\Str::slug($validated['name'])]);
        return redirect()->back()->with('success', 'Kategori "' . $validated['name'] . '" berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, \App\Models\Category $category) {
        $validated = $request->validate(['name' => 'required|string|max:255|unique:categories,name,' . $category->id]);
        $category->update(['name' => $validated['name'], 'slug' => \Illuminate\Support\Str::slug($validated['name'])]);
        return redirect()->back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(\App\Models\Category $category) {
        $name = $category->name;
        $category->delete();
        return redirect()->back()->with('success', 'Kategori "' . $name . '" berhasil dihapus.');
    }

    // ===================== STASIUN =====================
    public function stations() {
        return view('admin.stations', ['stations' => \App\Models\Station::latest()->get()]);
    }

    public function storeStation(Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:stations,name',
            'code' => 'required|string|max:10|unique:stations,code',
        ]);
        \App\Models\Station::create($validated);
        return redirect()->back()->with('success', 'Stasiun "' . $validated['name'] . '" berhasil ditambahkan.');
    }

    public function updateStation(Request $request, \App\Models\Station $station) {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:stations,name,' . $station->id,
            'code' => 'required|string|max:10|unique:stations,code,' . $station->id,
        ]);
        $station->update($validated);
        return redirect()->back()->with('success', 'Stasiun berhasil diperbarui.');
    }

    public function destroyStation(\App\Models\Station $station) {
        $name = $station->name;
        $station->delete();
        return redirect()->back()->with('success', 'Stasiun "' . $name . '" berhasil dihapus.');
    }

    // ===================== LOKASI PENYIMPANAN =====================
    public function storageLocations() {
        return view('admin.storage-locations', [
            'storageLocations' => \App\Models\StorageLocation::with('station')->latest()->get(),
            'stations' => \App\Models\Station::all(),
        ]);
    }

    public function storeStorageLocation(Request $request) {
        $validated = $request->validate([
            'station_id'  => 'required|exists:stations,id',
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);
        \App\Models\StorageLocation::create($validated);
        return redirect()->back()->with('success', 'Lokasi penyimpanan berhasil ditambahkan.');
    }

    public function updateStorageLocation(Request $request, \App\Models\StorageLocation $storageLocation) {
        $validated = $request->validate([
            'station_id'  => 'required|exists:stations,id',
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);
        $storageLocation->update($validated);
        return redirect()->back()->with('success', 'Lokasi penyimpanan berhasil diperbarui.');
    }

    public function destroyStorageLocation(\App\Models\StorageLocation $storageLocation) {
        $name = $storageLocation->name;
        $storageLocation->delete();
        return redirect()->back()->with('success', 'Lokasi penyimpanan "' . $name . '" berhasil dihapus.');
    }

    // ===================== BARANG TEMUAN =====================
    public function foundItems() {
        return view('admin.found-items', [
            'foundItems' => FoundItem::with(['category', 'station', 'user'])->latest()->get(),
        ]);
    }

    public function updateFoundItem(Request $request, FoundItem $foundItem) {
        $validated = $request->validate([
            'item_name'   => 'required|string|max:255',
            'description' => 'required|string',
            'status'      => 'required|in:tersedia,diklaim,diserahkan',
        ]);
        $foundItem->update($validated);
        return redirect()->back()->with('success', 'Barang temuan berhasil diperbarui.');
    }

    public function destroyFoundItem(FoundItem $foundItem) {
        if ($foundItem->image) \Illuminate\Support\Facades\Storage::disk('public')->delete($foundItem->image);
        $foundItem->delete();
        return redirect()->back()->with('success', 'Barang temuan berhasil dihapus.');
    }

    // ===================== LAPORAN KEHILANGAN =====================
    public function lostReports() {
        return view('admin.lost-reports', [
            'lostReports' => LostReport::with(['user', 'category', 'station'])->latest()->get(),
        ]);
    }

    public function updateLostReport(Request $request, LostReport $lostReport) {
        $validated = $request->validate([
            'item_name'   => 'required|string|max:255',
            'description' => 'required|string',
            'status'      => 'required|in:pending,ditemukan,selesai',
        ]);
        $lostReport->update($validated);
        return redirect()->back()->with('success', 'Laporan kehilangan berhasil diperbarui.');
    }

    public function destroyLostReport(LostReport $lostReport) {
        if ($lostReport->image) \Illuminate\Support\Facades\Storage::disk('public')->delete($lostReport->image);
        $lostReport->delete();
        return redirect()->back()->with('success', 'Laporan kehilangan berhasil dihapus.');
    }

    // ===================== KLAIM =====================
    public function claims() {
        return view('admin.claims', [
            'claims' => Claim::with(['user', 'foundItem'])->latest()->get(),
        ]);
    }

    public function destroyClaim(Claim $claim) {
        if ($claim->proof_image) \Illuminate\Support\Facades\Storage::disk('public')->delete($claim->proof_image);
        $claim->delete();
        return redirect()->back()->with('success', 'Data klaim berhasil dihapus.');
    }
}