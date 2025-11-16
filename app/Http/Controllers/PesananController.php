<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Models\Menu;
use App\Models\Pelanggan;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Group pesanan berdasarkan pelanggan, user, dan waktu (sampai menit saja)
        $pesanans = Pesanan::with(['menu', 'pelanggan', 'user', 'transaksis'])
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->groupBy(function($item) {
                        // Group by pelanggan, user, dan waktu sampai MENIT (bukan detik)
                        return $item->idpelanggan . '-' . $item->iduser . '-' . $item->created_at->format('Y-m-d H:i');
                    });
        
        return view('pesanans.index', compact('pesanans'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $menus = Menu::all();
        $pelanggans = Pelanggan::all();
        return view('pesanans.create', compact('menus', 'pelanggans'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'idpelanggan' => 'required|exists:pelanggans,idpelanggan',
            'pesanan' => 'required|array|min:1',
            'pesanan.*.idmenu' => 'required|exists:menus,idmenu',
            'pesanan.*.jumlah' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        
        try {
            // Gunakan timestamp yang SAMA untuk semua item dalam 1 transaksi
            $timestamp = now();
            $userId = auth()->id();
            
            foreach ($request->pesanan as $item) {
                Pesanan::create([
                    'idmenu' => $item['idmenu'],
                    'idpelanggan' => $request->idpelanggan,
                    'jumlah' => $item['jumlah'],
                    'iduser' => auth()->$userId(),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
            
            DB::commit();
            return redirect()->route('pesanans.index')->with('success', 'Pesanan berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan pesanan: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Pesanan $pesanan)
    {
        $pesanan->load(['menu', 'pelanggan', 'user']);
        
        // Ambil semua pesanan terkait (dalam rentang 1 menit yang sama)
        $createdAtMinute = $pesanan->created_at->format('Y-m-d H:i');
        $relatedPesanans = Pesanan::where('idpelanggan', $pesanan->idpelanggan)
                                   ->where('iduser', $pesanan->iduser)
                                   ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                                   ->with(['menu'])
                                   ->get();
        
        return view('pesanans.show', compact('pesanan', 'relatedPesanans'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Pesanan $pesanan)
    {
        $menus = Menu::all();
        $pelanggans = Pelanggan::all();
        
        // Ambil semua pesanan dengan pelanggan yang sama, user yang sama, dan waktu yang sama (sampai menit)
        $createdAtMinute = $pesanan->created_at->format('Y-m-d H:i');
        $relatedPesanans = Pesanan::where('idpelanggan', $pesanan->idpelanggan)
                                   ->where('iduser', $pesanan->iduser)
                                   ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                                   ->get();
        
        return view('pesanans.edit', compact('pesanan', 'menus', 'pelanggans', 'relatedPesanans'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pesanan $pesanan)
    {
        $request->validate([
            'idpelanggan' => 'required|exists:pelanggans,idpelanggan',
            'pesanan' => 'required|array|min:1',
            'pesanan.*.idpesanan' => 'nullable|exists:pesanans,idpesanan',
            'pesanan.*.idmenu' => 'required|exists:menus,idmenu',
            'pesanan.*.jumlah' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        
        try {
            $updatedIds = [];
            $timestamp = $pesanan->created_at;
            $createdAtMinute = $pesanan->created_at->format('Y-m-d H:i');
            
            foreach ($request->pesanan as $item) {
                if (!empty($item['idpesanan'])) {
                    // Update pesanan yang sudah ada
                    $existingPesanan = Pesanan::find($item['idpesanan']);
                    if ($existingPesanan) {
                        $existingPesanan->update([
                            'idmenu' => $item['idmenu'],
                            'idpelanggan' => $request->idpelanggan,
                            'jumlah' => $item['jumlah'],
                        ]);
                        $updatedIds[] = $item['idpesanan'];
                    }
                } else {
                    // Tambah pesanan baru
                    $newPesanan = Pesanan::create([
                        'idmenu' => $item['idmenu'],
                        'idpelanggan' => $request->idpelanggan,
                        'jumlah' => $item['jumlah'],
                        'iduser' => $pesanan->iduser,
                        'created_at' => $timestamp,
                        'updated_at' => now(),
                    ]);
                    $updatedIds[] = $newPesanan->idpesanan;
                }
            }
            
            // Hapus pesanan yang tidak ada di form (yang dihapus user)
            Pesanan::where('idpelanggan', $pesanan->idpelanggan)
                   ->where('iduser', $pesanan->iduser)
                   ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                   ->whereNotIn('idpesanan', $updatedIds)
                   ->delete();
            
            DB::commit();
            return redirect()->route('pesanans.index')->with('success', 'Pesanan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui pesanan: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pesanan $pesanan)
    {
        DB::beginTransaction();
        
        try {
            $createdAtMinute = $pesanan->created_at->format('Y-m-d H:i');
            
            // Hapus semua pesanan yang terkait (grup pesanan yang sama)
            Pesanan::where('idpelanggan', $pesanan->idpelanggan)
                   ->where('iduser', $pesanan->iduser)
                   ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                   ->delete();
            
            DB::commit();
            return redirect()->route('pesanans.index')->with('success', 'Pesanan berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus pesanan: ' . $e->getMessage());
        }
    }
}