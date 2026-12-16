<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('v_active_events');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }

        $events = $query->orderBy('event_date', 'asc')->get();
        $units = Unit::orderBy('name')->get();

        return view('events.catalog', compact('events', 'units'));
    }

    public function downloadIcs(Event $event)
    {
        $start = $event->event_date->format('Ymd\THis');
        $end = $event->event_date->copy()->addHours(2)->format('Ymd\THis');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Universitas Nusa Bangsa//UNB Event//ID',
            'BEGIN:VEVENT',
            'UID:unb-event-' . $event->id . '@unb.ac.id',
            'DTSTAMP:' . now()->format('Ymd\THis\Z'),
            'DTSTART:' . $start,
            'DTEND:' . $end,
            'SUMMARY:' . $event->title,
            'DESCRIPTION:' . preg_replace("/\r|\n/", ' ', $event->description),
            'LOCATION:' . $event->location,
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="event-' . $event->id . '.ics"',
        ]);
    }
}