<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Master Roles
        $roles = [
            1 => 'Administrator',
            2 => 'Tim Keuangan',
            3 => 'Panitia Event',
            4 => 'Member',
        ];
        foreach ($roles as $id => $name) {
            Role::updateOrCreate(['id' => $id], ['name' => $name]);
        }

        // 2. Master Units (Fakultas & Direktorat)
        $units = [
            ['code' => 'REKTORAT', 'name' => 'Rektorat Universitas Nusa Bangsa'],
            ['code' => 'DITMAWA', 'name' => 'Direktorat Kemahasiswaan'],
            ['code' => 'DITKEU', 'name' => 'Direktorat Keuangan'],
            ['code' => 'DITSI', 'name' => 'Direktorat Sistem Informasi'],
            ['code' => 'FTRC', 'name' => 'Fakultas Teknologi & Rekayasa Cerdas'],
            ['code' => 'FHBD', 'name' => 'Fakultas Hukum, Bisnis & Digital'],
        ];
        foreach ($units as $unit) {
            Unit::updateOrCreate(['code' => $unit['code']], ['name' => $unit['name']]);
        }

        $unitMap = Unit::pluck('id', 'code');
        $defaultPassword = Hash::make('password');

        // 3. Akun Master
        User::updateOrCreate(['email' => 'admin@unb.ac.id'], [
            'name' => 'Administrator UNB',
            'nim_nip' => '200115001',
            'role_id' => 1,
            'unit_id' => $unitMap['DITSI'],
            'directorate' => 'Direktorat Sistem Informasi',
            'phone' => '081200000001',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'keuangan@unb.ac.id'], [
            'name' => 'Staf Keuangan 1',
            'nim_nip' => '210310002',
            'role_id' => 2,
            'unit_id' => $unitMap['DITKEU'],
            'directorate' => 'Direktorat Keuangan',
            'phone' => '081200000002',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'keuangan2@unb.ac.id'], [
            'name' => 'Staf Keuangan 2',
            'nim_nip' => '210310005',
            'role_id' => 2,
            'unit_id' => $unitMap['DITKEU'],
            'directorate' => 'Direktorat Keuangan',
            'phone' => '081200000003',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        $panitiaFtrc = User::updateOrCreate(['email' => 'panitia.ftrc@unb.ac.id'], [
            'name' => 'Panitia Event FTRC',
            'nim_nip' => '720012',
            'role_id' => 3,
            'unit_id' => $unitMap['FTRC'],
            'academic_details' => ['fakultas' => 'FTRC', 'prodi' => 'Teknik Informatika'],
            'phone' => '081200000004',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        $panitiaDitmawa = User::updateOrCreate(['email' => 'panitia.ditmawa@unb.ac.id'], [
            'name' => 'Panitia Event Ditmawa',
            'nim_nip' => '220801003',
            'role_id' => 3,
            'unit_id' => $unitMap['DITMAWA'],
            'directorate' => 'Direktorat Kemahasiswaan',
            'phone' => '081200000005',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => '2272048@unb.ac.id'], [
            'name' => 'Budi Santoso (Mahasiswa)',
            'nim_nip' => '2272048',
            'role_id' => 4,
            'unit_id' => $unitMap['FTRC'],
            'academic_details' => ['fakultas' => 'FTRC', 'prodi' => 'Sistem Informasi'],
            'phone' => '081200000006',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'rudi.hermawan@unb.ac.id'], [
            'name' => 'Dr. Rudi Hermawan (Dosen)',
            'nim_nip' => '721045',
            'role_id' => 4,
            'unit_id' => $unitMap['FHBD'],
            'academic_details' => ['fakultas' => 'FHBD', 'prodi' => 'Manajemen'],
            'phone' => '081200000007',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        // 4. Contoh Event Awal + Sesi
        $event1 = Event::create([
            'title' => 'Seminar Nasional AI & Cloud Architecture 2026',
            'description' => 'Seminar teknologi terkini membahas implementasi AI generatif dan arsitektur cloud di industri.',
            'event_date' => now()->addDays(7),
            'location' => 'Auditorium Utama Gedung A UNB',
            'unit_id' => $unitMap['FTRC'],
            'organizer_unit' => 'Fakultas Teknologi & Rekayasa Cerdas',
            'speaker' => 'Prof. Dr. Hendra Wijaya',
            'price' => 50000.00,
            'max_participants' => 100,
            'status' => 'open',
            'created_by' => $panitiaFtrc->id,
        ]);

        EventSession::create([
            'event_id' => $event1->id,
            'session_title' => 'Sesi Utama - Keynote & Panel',
            'session_date' => now()->addDays(7),
            'requires_checkout' => true,
        ]);

        $event2 = Event::create([
            'title' => 'Workshop Kepemimpinan & Organisasi Mahasiswa',
            'description' => 'Pelatihan manajemen organisasi kampus gratis untuk seluruh mahasiswa aktif UNB.',
            'event_date' => now()->addDays(3),
            'location' => 'Aula Student Center UNB',
            'unit_id' => $unitMap['DITMAWA'],
            'organizer_unit' => 'Direktorat Kemahasiswaan',
            'speaker' => 'Dr. Sinta Pratiwi, M.Psi.',
            'price' => 0.00,
            'max_participants' => 50,
            'status' => 'open',
            'created_by' => $panitiaDitmawa->id,
        ]);

        EventSession::create([
            'event_id' => $event2->id,
            'session_title' => 'Sesi 1 - Leadership Essentials',
            'session_date' => now()->addDays(3),
            'requires_checkout' => false,
        ]);
    }
}