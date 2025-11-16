<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaksi;
use App\Models\Pesanan;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;

class LaporanController extends Controller
{
    /**
     * Tampilkan halaman utama laporan
     */
    public function index()
    {
        $userRole = auth()->user() ? auth()->user()->role : 'admin';
        
        $data = [
            'total_transaksi' => Transaksi::count(),
            'total_pesanan' => Pesanan::count(),
        ];

        switch ($userRole) {
            case 'owner':
                $data['total_penghasilan'] = Transaksi::sum('total');
                $data['penghasilan_hari_ini'] = Transaksi::whereDate('created_at', Carbon::today())->sum('total');
                $data['penghasilan_bulan_ini'] = Transaksi::whereMonth('created_at', Carbon::now()->month)
                    ->whereYear('created_at', Carbon::now()->year)
                    ->sum('total');
                break;
                
            case 'kasir':
                $data['transaksi_hari_ini'] = Transaksi::whereDate('created_at', Carbon::today())->count();
                $data['total_penghasilan_hari_ini'] = Transaksi::whereDate('created_at', Carbon::today())->sum('total');
                break;
                
            case 'waiter':
                $data['pesanan_belum_bayar'] = Pesanan::whereDoesntHave('transaksi')->count();
                $data['pesanan_hari_ini'] = Pesanan::whereDate('created_at', Carbon::today())->count();
                break;
        }

        return view('laporan.index', compact('data'));
    }

    /**
     * Laporan Transaksi
     */
    public function transaksi(Request $request)
    {
        $query = Transaksi::with(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user']);
        
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $allTransaksis = $query->orderBy('created_at', 'desc')->get();
        
        // Group transaksi berdasarkan pelanggan, user, dan waktu (sampai menit)
        $groupedTransaksis = $allTransaksis->groupBy(function($item) {
            if (!$item->pesanan) {
                return 'no-pesanan-' . $item->idtransaksi;
            }
            return $item->pesanan->idpelanggan . '-' . 
                   $item->pesanan->iduser . '-' . 
                   $item->created_at->format('Y-m-d H:i');
        });
        
        // Buat array untuk ditampilkan (satu baris per grup)
        $transaksis = $groupedTransaksis->map(function($group) {
            $firstTransaksi = $group->first();
            $totalGrup = $group->sum('total');
            // Cari transaksi yang memiliki bayar > total (transaksi utama)
            $bayarGrup = $group->filter(function($t) { 
                return $t->bayar > $t->total; 
            })->first()->bayar ?? $firstTransaksi->bayar;
            
            return (object) [
                'idtransaksi' => $firstTransaksi->idtransaksi,
                'created_at' => $firstTransaksi->created_at,
                'pelanggan' => $firstTransaksi->pesanan->pelanggan ?? null,
                'user' => $firstTransaksi->pesanan->user ?? null,
                'total' => $totalGrup,
                'bayar' => $bayarGrup,
                'status' => $firstTransaksi->status ?? 'lunas',
                'items' => $group->map(function($t) {
                    return [
                        'menu' => $t->pesanan->menu->namamenu ?? '-',
                        'jumlah' => $t->pesanan->jumlah ?? 0,
                        'harga' => $t->pesanan->menu->harga ?? 0,
                        'subtotal' => $t->total
                    ];
                })
            ];
        })->values();
        
        $total = $transaksis->sum('total');

        return view('laporan.transaksi', compact('transaksis', 'total'));
    }

    /**
     * Laporan Pesanan
     */
    public function pesanan(Request $request)
    {
        $query = Pesanan::with(['menu', 'pelanggan', 'transaksi', 'user']);
        
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $allPesanans = $query->orderBy('created_at', 'desc')->get();
        
        // Group pesanan berdasarkan pelanggan, user, dan waktu (sampai menit)
        $groupedPesanans = $allPesanans->groupBy(function($item) {
            return $item->idpelanggan . '-' . 
                   $item->iduser . '-' . 
                   $item->created_at->format('Y-m-d H:i');
        });
        
        // Buat array untuk ditampilkan (satu baris per grup)
        $pesanans = $groupedPesanans->map(function($group) {
            $firstPesanan = $group->first();
            $hasTransaksi = $group->first()->transaksi !== null;
            
            return (object) [
                'idpesanan' => $firstPesanan->idpesanan,
                'created_at' => $firstPesanan->created_at,
                'pelanggan' => $firstPesanan->pelanggan,
                'user' => $firstPesanan->user,
                'transaksi' => $hasTransaksi,
                'items' => $group->map(function($p) {
                    return [
                        'menu' => $p->menu->namamenu ?? '-',
                        'jumlah' => $p->jumlah ?? 0,
                        'harga' => $p->menu->harga ?? 0,
                        'subtotal' => ($p->menu->harga ?? 0) * ($p->jumlah ?? 0)
                    ];
                }),
                'total' => $group->sum(function($p) {
                    return ($p->menu->harga ?? 0) * ($p->jumlah ?? 0);
                })
            ];
        })->values();
        
        $total_pesanan = $pesanans->count();
        $total_belum_bayar = $pesanans->filter(function($pesanan) {
            return !$pesanan->transaksi;
        })->count();

        return view('laporan.pesanan', compact('pesanans', 'total_pesanan', 'total_belum_bayar'));
    }

    /**
     * Export laporan ke PDF
     */
    public function export($type, Request $request)
    {
        switch ($type) {
            case 'transaksi':
                $query = Transaksi::with(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user']);
                
                if ($request->filled('start_date')) {
                    $query->whereDate('created_at', '>=', $request->start_date);
                }
                
                if ($request->filled('end_date')) {
                    $query->whereDate('created_at', '<=', $request->end_date);
                }

                $allTransaksis = $query->orderBy('created_at', 'desc')->get();
                
                // Group transaksi berdasarkan pelanggan, user, dan waktu (sampai menit)
                $groupedTransaksis = $allTransaksis->groupBy(function($item) {
                    if (!$item->pesanan) {
                        return 'no-pesanan-' . $item->idtransaksi;
                    }
                    return $item->pesanan->idpelanggan . '-' . 
                           $item->pesanan->iduser . '-' . 
                           $item->created_at->format('Y-m-d H:i');
                });
                
                // Buat array untuk ditampilkan (satu baris per grup)
                $transaksis = $groupedTransaksis->map(function($group) {
                    $firstTransaksi = $group->first();
                    $totalGrup = $group->sum('total');
                    $bayarGrup = $group->filter(function($t) { 
                        return $t->bayar > $t->total; 
                    })->first()->bayar ?? $firstTransaksi->bayar;
                    
                    return (object) [
                        'idtransaksi' => $firstTransaksi->idtransaksi,
                        'created_at' => $firstTransaksi->created_at,
                        'pelanggan' => $firstTransaksi->pesanan->pelanggan ?? null,
                        'user' => $firstTransaksi->pesanan->user ?? null,
                        'total' => $totalGrup,
                        'bayar' => $bayarGrup,
                        'status' => $firstTransaksi->status ?? 'lunas',
                        'items' => $group->map(function($t) {
                            return [
                                'menu' => $t->pesanan->menu->namamenu ?? '-',
                                'jumlah' => $t->pesanan->jumlah ?? 0,
                                'harga' => $t->pesanan->menu->harga ?? 0,
                                'subtotal' => $t->total
                            ];
                        })
                    ];
                })->values();
                
                $total = $transaksis->sum('total');
                
                $pdf = Pdf::loadView('laporan.pdf.transaksi', compact('transaksis', 'total'));
                $pdf->setPaper('A4', 'landscape');
                return $pdf->download('laporan_transaksi_' . date('Y-m-d') . '.pdf');
                break;
                
            case 'pesanan':
                $query = Pesanan::with(['menu', 'pelanggan', 'transaksi', 'user']);
                
                if ($request->filled('start_date')) {
                    $query->whereDate('created_at', '>=', $request->start_date);
                }
                
                if ($request->filled('end_date')) {
                    $query->whereDate('created_at', '<=', $request->end_date);
                }

                $allPesanans = $query->orderBy('created_at', 'desc')->get();
                
                // Group pesanan berdasarkan pelanggan, user, dan waktu (sampai menit)
                $groupedPesanans = $allPesanans->groupBy(function($item) {
                    return $item->idpelanggan . '-' . 
                           $item->iduser . '-' . 
                           $item->created_at->format('Y-m-d H:i');
                });
                
                // Buat array untuk ditampilkan (satu baris per grup)
                $pesanans = $groupedPesanans->map(function($group) {
                    $firstPesanan = $group->first();
                    $hasTransaksi = $group->first()->transaksi !== null;
                    
                    return (object) [
                        'idpesanan' => $firstPesanan->idpesanan,
                        'created_at' => $firstPesanan->created_at,
                        'pelanggan' => $firstPesanan->pelanggan,
                        'user' => $firstPesanan->user,
                        'transaksi' => $hasTransaksi,
                        'items' => $group->map(function($p) {
                            return [
                                'menu' => $p->menu->namamenu ?? '-',
                                'jumlah' => $p->jumlah ?? 0,
                                'harga' => $p->menu->harga ?? 0,
                                'subtotal' => ($p->menu->harga ?? 0) * ($p->jumlah ?? 0)
                            ];
                        }),
                        'total' => $group->sum(function($p) {
                            return ($p->menu->harga ?? 0) * ($p->jumlah ?? 0);
                        })
                    ];
                })->values();
                
                $pdf = Pdf::loadView('laporan.pdf.pesanan', compact('pesanans'));
                $pdf->setPaper('A4', 'landscape');
                return $pdf->download('laporan_pesanan_' . date('Y-m-d') . '.pdf');
                break;
                
            default:
                abort(404);
        }
    }

    /**
     * Print laporan untuk kasir (stream langsung)
     */
    public function printReport($type, Request $request)
    {
        switch ($type) {
            case 'transaksi':
                $query = Transaksi::with(['pesanan.menu', 'pesanan.pelanggan', 'pesanan.user']);
                
                if ($request->filled('start_date')) {
                    $query->whereDate('created_at', '>=', $request->start_date);
                }
                
                if ($request->filled('end_date')) {
                    $query->whereDate('created_at', '<=', $request->end_date);
                }

                $allTransaksis = $query->orderBy('created_at', 'desc')->get();
                
                // Group transaksi berdasarkan pelanggan, user, dan waktu (sampai menit)
                $groupedTransaksis = $allTransaksis->groupBy(function($item) {
                    if (!$item->pesanan) {
                        return 'no-pesanan-' . $item->idtransaksi;
                    }
                    return $item->pesanan->idpelanggan . '-' . 
                           $item->pesanan->iduser . '-' . 
                           $item->created_at->format('Y-m-d H:i');
                });
                
                // Buat array untuk ditampilkan (satu baris per grup)
                $transaksis = $groupedTransaksis->map(function($group) {
                    $firstTransaksi = $group->first();
                    $totalGrup = $group->sum('total');
                    $bayarGrup = $group->filter(function($t) { 
                        return $t->bayar > $t->total; 
                    })->first()->bayar ?? $firstTransaksi->bayar;
                    
                    return (object) [
                        'idtransaksi' => $firstTransaksi->idtransaksi,
                        'created_at' => $firstTransaksi->created_at,
                        'pelanggan' => $firstTransaksi->pesanan->pelanggan ?? null,
                        'user' => $firstTransaksi->pesanan->user ?? null,
                        'total' => $totalGrup,
                        'bayar' => $bayarGrup,
                        'status' => $firstTransaksi->status ?? 'lunas',
                        'items' => $group->map(function($t) {
                            return [
                                'menu' => $t->pesanan->menu->namamenu ?? '-',
                                'jumlah' => $t->pesanan->jumlah ?? 0,
                                'harga' => $t->pesanan->menu->harga ?? 0,
                                'subtotal' => $t->total
                            ];
                        })
                    ];
                })->values();
                
                $total = $transaksis->sum('total');
                
                $pdf = Pdf::loadView('laporan.pdf.transaksi', compact('transaksis', 'total'));
                $pdf->setPaper('A4', 'landscape');
                return $pdf->stream('laporan_transaksi_' . date('Y-m-d') . '.pdf');
                break;
                
            case 'pesanan':
                $query = Pesanan::with(['menu', 'pelanggan', 'transaksi', 'user']);
                
                if ($request->filled('start_date')) {
                    $query->whereDate('created_at', '>=', $request->start_date);
                }
                
                if ($request->filled('end_date')) {
                    $query->whereDate('created_at', '<=', $request->end_date);
                }

                $allPesanans = $query->orderBy('created_at', 'desc')->get();
                
                // Group pesanan berdasarkan pelanggan, user, dan waktu (sampai menit)
                $groupedPesanans = $allPesanans->groupBy(function($item) {
                    return $item->idpelanggan . '-' . 
                           $item->iduser . '-' . 
                           $item->created_at->format('Y-m-d H:i');
                });
                
                // Buat array untuk ditampilkan (satu baris per grup)
                $pesanans = $groupedPesanans->map(function($group) {
                    $firstPesanan = $group->first();
                    $hasTransaksi = $group->first()->transaksi !== null;
                    
                    return (object) [
                        'idpesanan' => $firstPesanan->idpesanan,
                        'created_at' => $firstPesanan->created_at,
                        'pelanggan' => $firstPesanan->pelanggan,
                        'user' => $firstPesanan->user,
                        'transaksi' => $hasTransaksi,
                        'items' => $group->map(function($p) {
                            return [
                                'menu' => $p->menu->namamenu ?? '-',
                                'jumlah' => $p->jumlah ?? 0,
                                'harga' => $p->menu->harga ?? 0,
                                'subtotal' => ($p->menu->harga ?? 0) * ($p->jumlah ?? 0)
                            ];
                        }),
                        'total' => $group->sum(function($p) {
                            return ($p->menu->harga ?? 0) * ($p->jumlah ?? 0);
                        })
                    ];
                })->values();
                
                $pdf = Pdf::loadView('laporan.pdf.pesanan', compact('pesanans'));
                $pdf->setPaper('A4', 'landscape');
                return $pdf->stream('laporan_pesanan_' . date('Y-m-d') . '.pdf');
                break;
                
            default:
                abort(404);
        }
    }
}
