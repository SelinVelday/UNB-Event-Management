<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CommitteeController extends Controller
{
    private function authorizeOwner(Event $event): void
    {
        if ((int) $event->created_by !== (int) auth()->id()) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengelola event milik unit Anda sendiri.');
        }
    }

    public function index()
    {
        $events = Event::withCount('registrations')
            ->where('created_by', auth()->id())
            ->orderByDesc('event_date')
            ->get();

        return view('committee.events.index', compact('events'));
    }

    public function create()
    {
        $units = Unit::orderBy('name')->get();
        return view('committee.events.form', compact('units'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => 'required|date',
            'location' => 'required|string|max:255',
            'unit_id' => 'required|exists:units,id',
            'speaker' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'max_participants' => 'required|integer|min:1',
            'poster' => 'nullable|image|max:2048',
            'certificate_template' => 'nullable|image|max:4096',
        ]);

        $unit = Unit::findOrFail($data['unit_id']);
        $data['organizer_unit'] = $unit->name;
        $data['created_by'] = auth()->id();

        if ($request->hasFile('poster')) {
            $data['poster'] = $request->file('poster')->store('posters', 'public');
        }
        if ($request->hasFile('certificate_template')) {
            $data['certificate_template'] = $request->file('certificate_template')->store('cert_templates', 'public');
        }

        $event = Event::create($data);

        EventSession::create([
            'event_id' => $event->id,
            'session_title' => 'Sesi Utama',
            'session_date' => $event->event_date,
            'requires_checkout' => false,
        ]);

        return redirect()->route('committee.events.index')->with('success', 'Event berhasil dibuat.');
    }

    public function edit(Event $event)
    {
        $this->authorizeOwner($event);
        $units = Unit::orderBy('name')->get();
        return view('committee.events.form', compact('event', 'units'));
    }

    public function update(Request $request, Event $event)
    {
        $this->authorizeOwner($event);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => 'required|date',
            'location' => 'required|string|max:255',
            'speaker' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'max_participants' => 'required|integer|min:1',
            'status' => 'required|in:open,closed,finished',
            'certificate_template' => 'nullable|image|max:4096',
        ]);

        DB::statement('CALL sp_update_event(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $event->id,
            auth()->id(),
            $data['title'],
            $data['description'],
            $data['event_date'],
            $data['location'],
            $data['speaker'],
            $data['price'],
            $data['max_participants'],
            $data['status'],
        ]);

        if ($request->hasFile('certificate_template')) {
            $path = $request->file('certificate_template')->store('cert_templates', 'public');
            $event->update(['certificate_template' => $path]);
        }

        return redirect()->route('committee.events.index')->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(Event $event)
    {
        $this->authorizeOwner($event);
        $event->delete();
        return back()->with('success', 'Event berhasil dihapus.');
    }

    public function scanner(Event $event)
    {
        $this->authorizeOwner($event);
        $sessions = $event->sessions()->orderBy('session_date')->get();
        $attendances = DB::table('v_presensi_event')->where('event_id', $event->id)->orderByDesc('checked_in_at')->get();

        return view('committee.scanner', compact('event', 'sessions', 'attendances'));
    }

    public function processScan(Request $request, Event $event)
    {
        $this->authorizeOwner($event);

        $request->validate([
            'registration_code' => 'required|string',
            'session_id' => 'nullable|exists:event_sessions,id',
            'scan_type' => 'required|in:checkin,checkout',
        ]);

        try {
            DB::statement('CALL sp_scan_presensi(?, ?, ?, ?, @msg)', [
                trim($request->registration_code),
                $request->session_id,
                $request->scan_type,
                auth()->id(),
            ]);

            $result = DB::select('SELECT @msg AS message');
            $message = $result[0]->message ?? 'Terjadi kesalahan.';

            return response()->json([
                'success' => str_starts_with($message, 'SUCCESS'),
                'message' => $message,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Mengambil pesan asli dari SIGNAL SQLSTATE '45000' pada Trigger/SP
            $errorMessage = $e->errorInfo[2] ?? $e->getMessage();

            return response()->json([
                'success' => false,
                'message' => 'Gagal: ' . $errorMessage,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function generateCertificates(Event $event)
    {
        $this->authorizeOwner($event);

        if ($event->status !== 'finished') {
            return back()->withErrors(['event' => 'Ubah status event menjadi Finished terlebih dahulu sebelum menerbitkan sertifikat.']);
        }

        $registrations = $event->registrations()
            ->where('payment_status', 'verified')
            ->whereHas('attendances')
            ->with('user')
            ->get();

        $generated = 0;
        foreach ($registrations as $reg) {
            if ($reg->certificate) {
                continue;
            }

            $certNumber = 'UNB-CERT-' . $event->id . '-' . strtoupper(Str::random(8));
            $verifyUrl = route('certificate.verify', ['certificate_number' => $certNumber]);

            $pdf = Pdf::loadView('certificates.pdf-template', [
                'event' => $event,
                'user' => $reg->user,
                'certificate_number' => $certNumber,
                'verify_url' => $verifyUrl,
            ])->setPaper('a4', 'landscape');

            $filePath = 'certificates/' . $certNumber . '.pdf';
            Storage::disk('public')->put($filePath, $pdf->output());

            Certificate::create([
                'registration_id' => $reg->id,
                'certificate_number' => $certNumber,
                'file_path' => $filePath,
                'uploaded_by' => auth()->id(),
                'created_at' => now(),
            ]);

            $generated++;
        }

        return back()->with('success', "Berhasil menerbitkan {$generated} sertifikat PDF untuk peserta yang hadir.");
    }

    public function sessions(Event $event)
{
    $this->authorizeOwner($event);

    $sessions = $event->sessions()
        ->withCount('attendances')
        ->orderBy('session_date', 'asc')
        ->get();

    return view('committee.events.sessions', compact('event', 'sessions'));
}

public function storeSession(Request $request, Event $event)
{
    $this->authorizeOwner($event);

    $data = $request->validate([
        'session_title' => 'required|string|max:150',
        'session_date' => 'required|date',
        'requires_checkout' => 'nullable|boolean',
    ]);

    EventSession::create([
        'event_id' => $event->id,
        'session_title' => $data['session_title'],
        'session_date' => $data['session_date'],
        'requires_checkout' => $request->boolean('requires_checkout'),
    ]);

    return back()->with('success', 'Sesi event berhasil ditambahkan.');
}

public function destroySession(Event $event, EventSession $session)
{
    $this->authorizeOwner($event);

    if ((int) $session->event_id !== (int) $event->id) {
        abort(404, 'Sesi tidak ditemukan pada event ini.');
    }

    if ($session->attendances()->exists()) {
        return back()->withErrors([
            'session' => 'Sesi tidak dapat dihapus karena sudah memiliki data presensi peserta.',
        ]);
    }

    if ($event->sessions()->count() <= 1) {
        return back()->withErrors([
            'session' => 'Event harus memiliki minimal 1 sesi aktif.',
        ]);
    }

    $session->delete();

    return back()->with('success', 'Sesi event berhasil dihapus.');
}
}