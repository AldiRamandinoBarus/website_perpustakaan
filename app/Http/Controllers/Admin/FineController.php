<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FineController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $reason = $request->query('reason', 'all');
        $search = trim((string) $request->query('q', ''));

        $finesQuery = Fine::query()
            ->with(['member', 'loanItem.loan', 'loanItem.copy.book']);

        if ($status === 'unpaid') {
            $finesQuery->where('is_paid', false);
        } elseif ($status === 'paid') {
            $finesQuery->where('is_paid', true);
        }

        if (in_array($reason, ['late', 'damaged', 'lost'], true)) {
            $finesQuery->where('reason', $reason);
        }

        if ($search !== '') {
            $finesQuery->whereHas('member', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('member_code', 'like', "%{$search}%");
            });
        }

        $fines = $finesQuery
            ->orderBy('is_paid')
            ->orderByDesc('created_at')
            ->get();

        $totalUnpaid = (int) Fine::where('is_paid', false)->sum('amount');
        $totalPaid = (int) Fine::where('is_paid', true)->sum('amount');
        $unpaidCount = Fine::where('is_paid', false)->count();

        return view('admin.fines', compact(
            'fines',
            'status',
            'reason',
            'search',
            'totalUnpaid',
            'totalPaid',
            'unpaidCount'
        ));
    }

    public function pay(Fine $fine): RedirectResponse
    {
        if ($fine->is_paid) {
            return back()->with('error', 'Denda ini sudah berstatus lunas.');
        }

        $fine->update([
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        $amount = number_format($fine->amount, 0, ',', '.');

        return back()->with('success', "Denda sebesar Rp{$amount} atas nama {$fine->member->name} telah ditandai LUNAS.");
    }

    public function export(): StreamedResponse
    {
        $filename = 'laporan-denda-sirkulasi-'.now()->format('Y-m-d').'.csv';

        $fines = Fine::query()
            ->with(['member', 'loanItem.loan', 'loanItem.copy.book'])
            ->orderByDesc('created_at')
            ->get();

        return response()->streamDownload(function () use ($fines) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Kode Transaksi',
                'Kode Anggota',
                'Nama Anggota',
                'Judul Buku',
                'Barcode Eksemplar',
                'Alasan Denda',
                'Nominal (Rp)',
                'Status Pembayaran',
                'Tanggal Denda',
                'Tanggal Lunas',
            ]);

            foreach ($fines as $fine) {
                fputcsv($handle, [
                    $fine->loanItem?->loan?->loan_code ?? '-',
                    $fine->member?->member_code ?? '-',
                    $fine->member?->name ?? '-',
                    $fine->loanItem?->copy?->book?->title ?? '-',
                    $fine->loanItem?->copy?->barcode ?? '-',
                    $fine->reason_label,
                    $fine->amount,
                    $fine->is_paid ? 'Lunas' : 'Belum Lunas',
                    $fine->created_at?->format('Y-m-d H:i') ?? '-',
                    $fine->paid_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
