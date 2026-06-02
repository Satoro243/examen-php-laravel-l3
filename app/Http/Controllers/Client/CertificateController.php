<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function index()
    {
        $certificates = Certificate::with('trainingModule')
            ->where('user_id', auth()->id())
            ->latest('issued_at')
            ->paginate(10);

        return view('client.certificates.index', compact('certificates'));
    }

    public function download(Certificate $certificate)
    {
        abort_unless($certificate->user_id === auth()->id(), 403);

        if (! $certificate->pdf_path || ! Storage::disk('public')->exists($certificate->pdf_path)) {
            abort(404, 'Certificat PDF non trouvé.');
        }

        return Storage::disk('public')->download(
            $certificate->pdf_path,
            $certificate->certificate_number.'.pdf'
        );
    }
}
