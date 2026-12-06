<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class DocumentPdfController extends Controller
{
    public function show(Document $document): Response
    {
        $document->load(['customer', 'project', 'user', 'items']);
        $company = CompanyProfile::first();

        $pdf = Pdf::loadView('documents.pdf', compact('document', 'company'))
            ->setPaper('a4', 'portrait')
            ->setOption([
                'fontDir'         => storage_path('fonts'),
                'fontCache'       => storage_path('fonts'),
                'defaultFont'     => 'NotoSansJP',
                'isRemoteEnabled' => true,
            ]);

        $filename = $document->document_number . '.pdf';

        return $pdf->stream($filename);
    }
}
