<?php
namespace App\Http\Controllers;
use App\Models\LostReport;
use App\Models\Claim;
use App\Models\FoundItem;
use App\Models\Category;
use App\Models\Station;
use App\Http\Requests\StoreLostReportRequest;
use App\Http\Requests\StoreClaimRequest;
use App\Helpers\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CustomerController extends Controller {
    public function dashboard() {
        $reports = LostReport::with(['station', 'category', 'foundItem.storageLocation.station'])
            ->where('user_id', Auth::id())->latest()->get();
        $claims = Claim::with(['foundItem.storageLocation.station', 'foundItem.station'])
            ->where('user_id', Auth::id())->latest()->get();
        $categories = Category::all();
        $stations = Station::all();
        return view('customer.dashboard', compact('reports', 'claims', 'categories', 'stations'));
    }

    public function storeLostReport(StoreLostReportRequest $request) {
        $validated = $request->validated();
        if ($request->hasFile('image')) {
            $filename = Str::uuid() . '.' . $request->image->extension();
            $request->image->storeAs('lost_reports', $filename, 'public');
            $validated['image'] = 'lost_reports/' . $filename;
        }
        $validated['user_id'] = Auth::id();
        LostReport::create($validated);
        ActivityLogger::log('membuat laporan', 'Melaporkan barang hilang: ' . $request->item_name);
        return redirect()->back()->with('success', 'Laporan kehilangan Anda berhasil disimpan.');
    }

    public function storeClaim(StoreClaimRequest $request) {
        $validated = $request->validated();

        // Check that the found item still exists and is available for claiming
        $foundItem = FoundItem::find($validated['found_item_id']);
        if (!$foundItem) {
            return redirect()->back()->with('error', 'Barang temuan tidak ditemukan.');
        }
        if ($foundItem->status !== 'tersedia') {
            return redirect()->back()->with('error', 'Barang ini sudah diklaim oleh penumpang lain atau sudah diserahkan.');
        }

        // Prevent duplicate claims from the same user for the same item
        $existingClaim = Claim::where('user_id', Auth::id())
            ->where('found_item_id', $validated['found_item_id'])
            ->whereIn('status', ['pending', 'diverifikasi'])
            ->first();

        if ($existingClaim) {
            return redirect()->back()->with('error', 'Anda sudah pernah mengajukan klaim untuk barang ini.');
        }

        if ($request->hasFile('proof_image')) {
            $filename = Str::uuid() . '.' . $request->proof_image->extension();
            $request->proof_image->storeAs('claims', $filename, 'public');
            $validated['proof_image'] = 'claims/' . $filename;
        }

        $validated['user_id'] = Auth::id();
        $claim = Claim::create($validated);

        // Mark the item as claimed to prevent others from claiming it
        $claim->foundItem()->update(['status' => 'diklaim']);

        return redirect()->route('customer.dashboard')->with('success', 'Klaim terkirim, menunggu verifikasi petugas.');
    }
}