<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $pending = DB::table('v_pembayaran_pending')
            ->when($request->unit_id, fn($q) => $q->where('unit_id', $request->unit_id))
            ->orderBy('registered_at', 'asc')
            ->get();

        $revenue = DB::table('v_laporan_pendapatan')
            ->when($request->unit_id, fn($q) => $q->where('unit_id', $request->unit_id))
            ->when($request->event_title, fn($q) => $q->where('event_title', 'like', '%' . $request->event_title . '%'))
            ->get();

        $units = Unit::orderBy('name')->get();

        return view('finance.index', compact('pending', 'revenue', 'units'));
    }

    public function verify(Request $request, int $registrationId)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected',
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:255',
        ]);

        DB::statement('CALL sp_verifikasi_pembayaran(?, ?, ?, ?)', [
            $registrationId,
            $request->status,
            $request->rejection_reason,
            auth()->id(),
        ]);

        return back()->with('success', 'Verifikasi pembayaran berhasil diproses.');
    }

    public function exportCsv(Request $request)
    {
        $rows = DB::table('v_laporan_pendapatan')
            ->when($request->unit_id, fn($q) => $q->where('unit_id', $request->unit_id))
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="laporan-pendapatan-unb.csv"',
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Event', 'Unit', 'Harga', 'Peserta Lunas', 'Total Pendapatan', 'Verifikator']);
            foreach ($rows as $row) {
                fputcsv($file, [
                    $row->event_title,
                    $row->unit_name,
                    $row->price,
                    $row->total_verified,
                    $row->total_revenue,
                    $row->verifiers,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        $revenue = DB::table('v_laporan_pendapatan')
            ->when($request->unit_id, fn($q) => $q->where('unit_id', $request->unit_id))
            ->get();

        $pdf = Pdf::loadView('finance.report-pdf', compact('revenue'));
        return $pdf->download('laporan-pendapatan-unb.pdf');
    }
}