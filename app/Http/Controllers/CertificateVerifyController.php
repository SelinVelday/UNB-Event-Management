<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CertificateVerifyController extends Controller
{
    public function verify(Request $request, ?string $certificate_number = null)
    {
        $number = $certificate_number ?? $request->query('certificate_number');
        $certificate = null;

        if ($number) {
            $certificate = DB::table('v_sertifikat_peserta')
                ->where('certificate_number', $number)
                ->first();
        }

        return view('certificates.verify', compact('certificate', 'number'));
    }
}