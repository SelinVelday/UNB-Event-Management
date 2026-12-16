<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventFeedback;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MemberController extends Controller
{
    public function myEvents()
    {
        $registrations = Registration::with('event')
            ->where('user_id', auth()->id())
            ->whereHas('event', fn($q) => $q->whereIn('status', ['open', 'closed']))
            ->orderByDesc('created_at')
            ->get();

        return view('member.my-events', compact('registrations'));
    }

    public function register(Event $event)
    {
        try {
            Registration::create([
                'user_id' => auth()->id(),
                'event_id' => $event->id,
                'registration_code' => '',
            ]);
            return redirect()->route('member.my-events')->with('success', 'Pendaftaran berhasil diproses.');
        } catch (\Throwable $e) {
            return back()->withErrors(['register' => $e->getMessage()]);
        }
    }

    public function uploadProof(Request $request, Registration $registration)
    {
        abort_if($registration->user_id !== auth()->id(), 403);

        $request->validate([
            'payment_proof' => 'required|image|max:2048',
        ]);

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');

        $registration->update([
            'payment_proof' => $path,
            'payment_status' => 'pending',
            'rejection_reason' => null,
        ]);

        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi Tim Keuangan.');
    }

    public function cancel(Registration $registration)
    {
        abort_if($registration->user_id !== auth()->id(), 403);

        if (!in_array($registration->payment_status, ['pending', 'waitlist'], true)) {
            return back()->withErrors(['cancel' => 'Hanya pendaftaran pending atau waitlist yang dapat dibatalkan.']);
        }

        $eventId = $registration->event_id;
        $registration->delete();

        DB::statement('CALL sp_promote_waitlist(?)', [$eventId]);

        return back()->with('success', 'Pendaftaran berhasil dibatalkan.');
    }

    public function history()
    {
        $historyEvents = Registration::with(['event', 'attendances', 'feedback', 'certificate'])
            ->where('user_id', auth()->id())
            ->whereHas('event', fn($q) => $q->where('status', 'finished'))
            ->orderByDesc('created_at')
            ->get();

        return view('member.history', compact('historyEvents'));
    }

    public function submitFeedback(Request $request, Registration $registration)
    {
        abort_if($registration->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comments' => 'required|string|max:1000',
        ]);

        EventFeedback::updateOrCreate(
            ['registration_id' => $registration->id],
            ['rating' => $data['rating'], 'comments' => $data['comments'], 'submitted_at' => now()]
        );

        return back()->with('success', 'Terima kasih! Kuesioner evaluasi berhasil disimpan. Tombol unduh sertifikat kini aktif.');
    }

    public function downloadCertificate(Registration $registration)
    {
        abort_if($registration->user_id !== auth()->id(), 403);

        if (!$registration->feedback) {
            return back()->withErrors(['cert' => 'Anda wajib mengisi kuesioner evaluasi acara sebelum mengunduh sertifikat.']);
        }

        if (!$registration->certificate || !Storage::disk('public')->exists($registration->certificate->file_path)) {
            return back()->withErrors(['cert' => 'Sertifikat belum diterbitkan oleh panitia.']);
        }

        return Storage::disk('public')->download($registration->certificate->file_path);
    }
}