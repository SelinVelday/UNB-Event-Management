<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminUserController extends Controller
{
    public function dashboard()
    {
        $unitStats = DB::table('units as u')
            ->leftJoin('events as e', 'e.unit_id', '=', 'u.id')
            ->leftJoin('registrations as r', function ($join) {
                $join->on('r.event_id', '=', 'e.id')
                     ->where('r.payment_status', '=', 'verified')
                     ->whereNull('r.deleted_at');
            })
            ->select('u.code', 'u.name', DB::raw('COUNT(r.id) as total_participants'))
            ->groupBy('u.id', 'u.code', 'u.name')
            ->get();

        $totalVerified = DB::table('registrations')->where('payment_status', 'verified')->whereNull('deleted_at')->count();
        $totalAttended = DB::table('attendances')->distinct('registration_id')->count('registration_id');
        $attendanceRatio = $totalVerified > 0 ? round(($totalAttended / $totalVerified) * 100, 1) : 0;

        return view('admin.dashboard', compact('unitStats', 'totalVerified', 'totalAttended', 'attendanceRatio'));
    }

    public function index(Request $request)
    {
        $query = User::with(['role', 'unit']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('nim_nip', 'like', "%{$s}%");
            });
        }

        if ($request->filled('role_id')) {
            if ($request->role_id === 'none') {
                $query->whereNull('role_id');
            } else {
                $query->where('role_id', $request->role_id);
            }
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }

        if ($request->filled('fakultas')) {
            $query->where('academic_details->fakultas', 'like', '%' . $request->fakultas . '%');
        }

        if ($request->filled('prodi')) {
            $query->where('academic_details->prodi', 'like', '%' . $request->prodi . '%');
        }

        $users = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $roles = Role::all();
        $units = Unit::all();

        return view('admin.users.index', compact('users', 'roles', 'units'));
    }

    public function toggleActive(User $user)
    {
        $old = $user->is_active;
        $user->update(['is_active' => !$old]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $user->is_active ? 'ACTIVATE_USER' : 'DEACTIVATE_USER',
            'table_name' => 'users',
            'record_id' => $user->id,
            'old_values' => ['is_active' => $old],
            'new_values' => ['is_active' => $user->is_active],
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', 'Status akun pengguna berhasil diperbarui.');
    }

    public function revokeRole(User $user)
    {
        DB::statement('CALL sp_hapus_role_user(?, ?)', [$user->id, auth()->id()]);
        return back()->with('success', 'Peran pengguna berhasil dicabut dan akun dinonaktifkan.');
    }

    public function transferForm()
    {
        $events = Event::with(['creator', 'unit'])->orderByDesc('event_date')->get();
        $committees = User::where('role_id', 3)->where('is_active', true)->get();

        return view('admin.transfer', compact('events', 'committees'));
    }

    public function transferOwner(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'new_panitia_id' => 'required|exists:users,id',
        ]);

        DB::statement('CALL sp_transfer_event_owner(?, ?, ?)', [
            $request->event_id,
            $request->new_panitia_id,
            auth()->id(),
        ]);

        return back()->with('success', 'Kepemilikan event berhasil dipindahkan.');
    }

    public function auditLogs()
    {
        $logs = AuditLog::with('user')->orderByDesc('created_at')->paginate(20);
        return view('admin.audit-logs', compact('logs'));
    }
}