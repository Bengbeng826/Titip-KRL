<?php
namespace App\Http\Controllers;
use App\Models\Claim;
use App\Models\ItemHandover;
use App\Models\LostReport;
use App\Models\Category;
use App\Models\Station;
use App\Models\StorageLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PetugasStasiunController extends Controller {
    public function index() {
        return view('petugas_stasiun.claims', [
            'claims' => Claim::with(['user', 'foundItem'])->latest()->get(),
            'storageLocations' => StorageLocation::with('station')->latest()->get(),
            'stations' => Station::all(),
        ]);
    }

    public function lostReports() {
        return view('petugas_stasiun.lost-reports', [
            'lostReports' => LostReport::with(['user', 'category', 'station', 'foundItem.storageLocation.station'])->latest()->get(),
            'categories'  => Category::all(),
            'stations'    => Station::all(),
            'foundItems'  => \App\Models\FoundItem::with(['station', 'storageLocation'])->where('status', 'tersedia')->latest()->get(),
        ]);
    }

    public function storeLostReport(Request $request) {
        $validated = $request->validate([
            'item_name'   => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'station_id'  => 'required|exists:stations,id',
            'description' => 'required|string',
            'lost_date'   => 'required|date|before_or_equal:today',
            'image'       => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);
        if ($request->hasFile('image')) {
            $filename = Str::uuid() . '.' . $request->image->extension();
            $request->image->storeAs('lost_reports', $filename, 'public');
            $validated['image'] = 'lost_reports/' . $filename;
        }
        $validated['user_id'] = Auth::id();
        $validated['status']  = 'pending';
        LostReport::create($validated);
        return redirect()->route('petugas-stasiun.lost-reports')->with('success', 'Laporan kehilangan berhasil ditambahkan.');
    }

    public function updateLostReport(Request $request, LostReport $lostReport) {
        $validated = $request->validate([
            'item_name'     => 'required|string|max:255',
            'category_id'   => 'required|exists:categories,id',
            'station_id'    => 'required|exists:stations,id',
            'description'   => 'required|string',
            'lost_date'     => 'required|date',
            'status'        => 'required|in:pending,ditemukan,selesai',
            'found_item_id' => 'nullable|exists:found_items,id',
        ]);
        $lostReport->update($validated);
        return redirect()->route('petugas-stasiun.lost-reports')->with('success', 'Laporan kehilangan berhasil diperbarui.');
    }

    public function show(Claim $claim) {
        $claim->load(['user', 'foundItem.category', 'foundItem.station', 'foundItem.storageLocation', 'handover']);
        return view('petugas_stasiun.claim-detail', compact('claim'));
    }

    public function storeLocation(Request $request) {
        $validated = $request->validate([
            'station_id' => ['required', 'exists:stations,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        StorageLocation::create($validated);

        return redirect()->route('petugas-stasiun.claims')->with('success', 'Lokasi penyimpanan berhasil ditambahkan.');
    }

    public function verify(Request $request, Claim $claim) {
        // Only allow verifying pending claims
        if ($claim->status !== 'pending') {
            return redirect()->back()->with('error', 'Klaim ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['diverifikasi', 'ditolak'])],
            'rejection_reason' => 'required_if:status,ditolak|nullable|string|max:500',
        ]);

        $updateData = [
            'status' => $validated['status'],
            'verifier_id' => Auth::id(),
        ];

        if ($validated['status'] === 'ditolak') {
            $updateData['rejection_reason'] = $validated['rejection_reason'] ?? null;
            // Release the item back to available when rejected
            $claim->foundItem()->update(['status' => 'tersedia']);
        }

        if ($validated['status'] === 'diverifikasi') {
            // Mark the found item as claimed so others can't claim it
            $claim->foundItem()->update(['status' => 'diklaim']);
        }

        $claim->update($updateData);

        $msg = $validated['status'] === 'diverifikasi'
            ? 'Klaim berhasil diverifikasi dan disetujui.'
            : 'Klaim ditolak. Alasan: ' . ($validated['rejection_reason'] ?? '-');

        return redirect()->back()->with('success', $msg);
    }

    public function handover(Request $request, Claim $claim) {
        // Only allow handover for verified (approved) claims
        if ($claim->status !== 'diverifikasi') {
            return redirect()->back()->with('error', 'Klaim harus diverifikasi terlebih dahulu sebelum penyerahan.');
        }

        $validated = $request->validate([
            'handover_photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
            'receiver_name' => 'required|string|max:255',
            'receiver_id_card' => 'required|string|max:100',
        ]);

        $filename = Str::uuid() . '.' . $request->handover_photo->extension();
        $request->handover_photo->storeAs('handovers', $filename, 'public');

        ItemHandover::create([
            'claim_id' => $claim->id,
            'user_id' => Auth::id(),
            'handover_photo' => 'handovers/' . $filename,
            'receiver_name' => $validated['receiver_name'],
            'receiver_id_card' => $validated['receiver_id_card'],
        ]);

        $claim->update(['status' => 'selesai']);
        $claim->foundItem()->update(['status' => 'diserahkan']);

        return redirect()->back()->with('success', 'Penyerahan barang berhasil dicatat.');
    }
}