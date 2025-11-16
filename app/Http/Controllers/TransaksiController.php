<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaksi;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class TransaksiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Query dengan relasi yang diperlukan
        $query = Transaksi::with(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user']);
        
        // Filter by date if provided
        if (request('tanggal')) {
            $query->whereDate('created_at', request('tanggal'));
        }
        
        $allTransaksis = $query->orderBy('created_at', 'desc')->get();
        
        // Cek apakah ada data
        if ($allTransaksis->isEmpty()) {
            $transaksis = collect([]);
        } else {
            // Group transaksi berdasarkan pelanggan dan waktu yang sama (sampai menit)
            $transaksis = $allTransaksis->groupBy(function($item) {
                // Pastikan relasi pesanan ada
                if (!$item->pesanan) {
                    return 'no-pesanan-' . $item->idtransaksi;
                }
                
                return $item->pesanan->idpelanggan . '-' . 
                       $item->pesanan->iduser . '-' . 
                       $item->created_at->format('Y-m-d H:i');
            });
        }
        
        return view('transaksis.index', compact('transaksis'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Ambil semua pesanan yang belum memiliki transaksi, digroup
        $allPesanans = Pesanan::with(['pelanggan', 'menu', 'user'])
            ->whereDoesntHave('transaksi')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Group pesanan berdasarkan pelanggan, user, dan waktu (sampai menit)
        $pesanansBelumBayar = $allPesanans->groupBy(function($item) {
            return $item->idpelanggan . '-' . 
                   $item->iduser . '-' . 
                   $item->created_at->format('Y-m-d H:i');
        });

        return view('transaksis.create', compact('pesanansBelumBayar'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validasi input
        $request->validate([
            'selected_pesanan' => 'required|array|min:1',
            'selected_pesanan.*' => 'required|array',
            'selected_pesanan.*.*' => 'exists:pesanans,idpesanan',
            'total' => 'required|numeric|min:0',
            'bayar' => 'required|numeric|min:0',
        ], [
            'selected_pesanan.required' => 'Pilih minimal satu pesanan',
            'selected_pesanan.min' => 'Pilih minimal satu pesanan',
            'bayar.required' => 'Jumlah bayar harus diisi',
            'bayar.min' => 'Jumlah bayar tidak boleh kurang dari 0',
        ]);

        // Validasi jumlah bayar tidak boleh kurang dari total
        if ($request->bayar < $request->total) {
            return back()->with('error', 'Jumlah bayar tidak boleh kurang dari total!')->withInput();
        }

        DB::beginTransaction();
        try {
            $totalVerifikasi = 0;
            $allPesananIds = [];
            
            // Flatten array pesanan dari multiple grup (group key format: idpelanggan-iduser-timestamp)
            foreach ($request->selected_pesanan as $groupKey => $pesananIds) {
                foreach ($pesananIds as $idpesanan) {
                    $allPesananIds[] = $idpesanan;
                }
            }

            // Gunakan timestamp yang sama untuk semua transaksi dalam grup
            $timestamp = now();

            // Proses setiap pesanan yang dipilih
            $firstTransaksiId = null;
            
            foreach ($allPesananIds as $index => $idpesanan) {
                $pesanan = Pesanan::with('menu')->findOrFail($idpesanan);
                
                // Cek apakah pesanan sudah punya transaksi
                if ($pesanan->transaksi()->exists()) {
                    throw new \Exception("Pesanan ID {$idpesanan} sudah memiliki transaksi!");
                }

                // Hitung total untuk pesanan ini
                $calculatedTotal = $pesanan->jumlah * $pesanan->menu->harga;
                $totalVerifikasi += $calculatedTotal;

                // Buat transaksi baru
                $transaksi = new Transaksi();
                $transaksi->idpesanan = $pesanan->idpesanan;
                $transaksi->total = $calculatedTotal;
                $transaksi->status = 'lunas';
                
                // Untuk transaksi pertama, gunakan jumlah bayar dari input
                // Untuk transaksi selanjutnya, set bayar sama dengan total
                if ($index === 0) {
                    $transaksi->bayar = $request->bayar;
                } else {
                    $transaksi->bayar = $calculatedTotal;
                }
                
                // Set timestamp yang sama untuk semua transaksi dalam grup
                $transaksi->created_at = $timestamp;
                $transaksi->updated_at = $timestamp;
                
                $transaksi->save();
                
                // Simpan ID transaksi pertama untuk redirect (setelah save)
                if ($firstTransaksiId === null) {
                    $firstTransaksiId = $transaksi->idtransaksi;
                }
            }

            // Validasi total yang dihitung dengan total dari form
            if (abs($totalVerifikasi - $request->total) > 0.01) {
                throw new \Exception('Total harga tidak sesuai dengan pesanan. Silakan refresh halaman dan coba lagi.');
            }

            DB::commit();
            
            return redirect()->route('transaksis.create')
                ->with('success', 'Transaksi berhasil disimpan! ' . count($allPesananIds) . ' pesanan telah dibayar.')
                ->with('last_transaksi_id', $firstTransaksiId);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan transaksi: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user']);
        
        // Ambil semua transaksi terkait (dalam grup yang sama)
        $createdAtMinute = $transaksi->created_at->format('Y-m-d H:i');
        $relatedTransaksis = Transaksi::with(['pesanan.menu'])
                                ->whereHas('pesanan', function($q) use ($transaksi) {
                                    $q->where('idpelanggan', $transaksi->pesanan->idpelanggan)
                                      ->where('iduser', $transaksi->pesanan->iduser);
                                })
                                ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                                ->get();
        
        return view('transaksis.show', compact('transaksi', 'relatedTransaksis'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaksi $transaksi)
    {
        $transaksi->load(['pesanan.pelanggan', 'pesanan.menu', 'pesanan.user']);
        
        // Ambil semua transaksi terkait (dalam grup yang sama)
        $createdAtMinute = $transaksi->created_at->format('Y-m-d H:i');
        $relatedTransaksis = Transaksi::with(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user'])
                                ->whereHas('pesanan', function($q) use ($transaksi) {
                                    $q->where('idpelanggan', $transaksi->pesanan->idpelanggan)
                                      ->where('iduser', $transaksi->pesanan->iduser);
                                })
                                ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                                ->orderBy('idtransaksi')
                                ->get();
        
        // Hitung total dari semua transaksi terkait
        $totalSemua = $relatedTransaksis->sum('total');
        $bayarSemua = $transaksi->bayar; // Ambil bayar dari transaksi utama
        
        return view('transaksis.edit', compact('transaksi', 'relatedTransaksis', 'totalSemua', 'bayarSemua'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaksi $transaksi)
    {
        $request->validate([
            'total' => 'required|numeric|min:0',
            'bayar' => 'required|numeric|min:0',
        ]);

        // Pastikan bayar >= total
        if ($request->bayar < $request->total) {
            return back()->with('error', 'Jumlah bayar tidak boleh kurang dari total.');
        }

        DB::beginTransaction();
        try {
            // Ambil semua transaksi terkait (dalam grup yang sama)
            $createdAtMinute = $transaksi->created_at->format('Y-m-d H:i');
            $relatedTransaksis = Transaksi::with(['pesanan.menu'])
                                    ->whereHas('pesanan', function($q) use ($transaksi) {
                                        $q->where('idpelanggan', $transaksi->pesanan->idpelanggan)
                                          ->where('iduser', $transaksi->pesanan->iduser);
                                    })
                                    ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                                    ->get();
            
            // Hitung total dari semua transaksi terkait
            $totalVerifikasi = $relatedTransaksis->sum('total');
            
            // Validasi apakah total yang dikirim sama dengan total yang dihitung
            if (abs($request->total - $totalVerifikasi) > 0.01) {
                throw new \Exception('Total harga tidak sesuai dengan transaksi terkait. Silakan refresh halaman dan coba lagi.');
            }

            // Update bayar pada transaksi utama (yang memiliki bayar penuh)
            // Transaksi lain tetap dengan bayar = total
            foreach ($relatedTransaksis as $index => $t) {
                if ($t->idtransaksi == $transaksi->idtransaksi || $t->bayar > $t->total) {
                    $t->bayar = $request->bayar;
                } else {
                    $t->bayar = $t->total;
                }
                $t->save();
            }

            DB::commit();
            return redirect()->route('transaksis.index')->with('success', 'Transaksi berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate transaksi: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transaksi $transaksi)
    {
        DB::beginTransaction();
        
        try {
            $createdAtMinute = $transaksi->created_at->format('Y-m-d H:i');
            
            // Hapus semua transaksi yang terkait (grup transaksi yang sama)
            Transaksi::whereHas('pesanan', function($q) use ($transaksi) {
                        $q->where('idpelanggan', $transaksi->pesanan->idpelanggan)
                          ->where('iduser', $transaksi->pesanan->iduser);
                    })
                    ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                    ->delete();
            
            DB::commit();
            return redirect()->route('transaksis.index')->with('success', 'Transaksi berhasil dihapus!');
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Print receipt for transaction
     */
    public function printReceipt(Transaksi $transaksi)
    {
        $transaksi->load(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user']);
        
        // Ambil semua transaksi terkait untuk dicetak dalam satu struk
        $createdAtMinute = $transaksi->created_at->format('Y-m-d H:i');
        $relatedTransaksis = Transaksi::with(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user'])
                                ->whereHas('pesanan', function($q) use ($transaksi) {
                                    $q->where('idpelanggan', $transaksi->pesanan->idpelanggan)
                                      ->where('iduser', $transaksi->pesanan->iduser);
                                })
                                ->whereRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') = ?", [$createdAtMinute])
                                ->orderBy('idtransaksi')
                                ->get();
        
        $pdf = Pdf::loadView('receipt.pdf', compact('transaksi', 'relatedTransaksis'));
        $pdf->setPaper('A4', 'portrait');
        
        return $pdf->stream('struk_transaksi_' . $transaksi->idtransaksi . '.pdf');
    }

    /**
     * Alias method untuk kompatibilitas route
     */
    public function receipt(Transaksi $transaksi)
    {
        return $this->printReceipt($transaksi);
    }
}