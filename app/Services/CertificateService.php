<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\User;
use App\Models\TrainingModule;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateService
{
    public function issue(User $user, TrainingModule $module): Certificate
    {
        $certificate = Certificate::firstOrCreate(
            ['user_id' => $user->id, 'training_module_id' => $module->id],
            [
                'certificate_number' => 'CERT-'.strtoupper(Str::random(8)).'-'.now()->format('Y'),
                'issued_at' => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'user' => $user,
            'module' => $module,
        ]);

        $path = 'certificates/'.$certificate->certificate_number.'.pdf';
        Storage::disk('public')->put($path, $pdf->output());

        $certificate->update(['pdf_path' => $path]);

        return $certificate->fresh();
    }
}
