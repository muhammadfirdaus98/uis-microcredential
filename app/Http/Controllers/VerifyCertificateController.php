<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public page behind the QR code: is this certificate real? It only works
 * with the code on the certificate, so nobody can list the names of students.
 */
class VerifyCertificateController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $code = $this->clean($request->query('code'));

        return $code === ''
            ? Inertia::render('verify', ['code' => null, 'isNumber' => false, 'certificate' => null])
            : to_route('verify.show', ['code' => Certificate::formatCode($code)]);
    }

    public function show(string $code): Response
    {
        $code = $this->clean($code);

        // The certificate number is easy to guess, so it never opens a certificate.
        // Only its shape is checked: this does not tell if the number exists.
        if (preg_match('/^UISMC(\d{4})(\d{5,})$/', $code, $number) === 1) {
            return Inertia::render('verify', [
                'code' => "UIS-MC-{$number[1]}-{$number[2]}",
                'isNumber' => true,
                'certificate' => null,
            ]);
        }

        $certificate = Certificate::query()->where('verify_code', $code)->first();

        return Inertia::render('verify', [
            'code' => Certificate::formatCode($code),
            'isNumber' => false,
            'certificate' => $certificate === null ? null : [
                'studentName' => $certificate->student_name,
                'courseTitle' => $certificate->course_title,
                'serialNo' => $certificate->serial_no,
                'issuedAt' => $certificate->issued_at,
                'isValid' => $certificate->isValid(),
            ],
        ]);
    }

    /**
     * People type it with spaces, dashes or small letters.
     */
    private function clean(mixed $code): string
    {
        return is_string($code) ? Str::limit((string) preg_replace('/[^A-Z0-9]/', '', Str::upper($code)), 20, '') : '';
    }
}
