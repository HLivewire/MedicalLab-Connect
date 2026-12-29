<?php

namespace App\Http\Controllers;

use App\Models\InstitutionDocument;
use App\Models\ProfessionalDocument;
use App\Models\ProfessionalLicense;
use App\Services\PrivateStorageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureDocumentDownloadController extends Controller
{
    public function __construct(private readonly PrivateStorageService $storage) {}

    public function professionalDocument(Request $request, ProfessionalDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        $isInline = $request->boolean('inline');

        activity()
            ->causedBy($request->user())
            ->performedOn($document)
            ->log(($isInline ? 'Previewed' : 'Downloaded').' private professional document: '.$document->title);

        return $isInline
            ? $this->storage->inline($document->file_path, $document->original_name, $document->disk)
            : $this->storage->download($document->file_path, $document->original_name, $document->disk);
    }

    public function institutionDocument(Request $request, InstitutionDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        $isInline = $request->boolean('inline');

        activity()
            ->causedBy($request->user())
            ->performedOn($document)
            ->log(($isInline ? 'Previewed' : 'Downloaded').' private institution document: '.$document->title);

        return $isInline
            ? $this->storage->inline($document->file_path, $document->original_name, $document->disk)
            : $this->storage->download($document->file_path, $document->original_name, $document->disk);
    }

    public function licenseDocument(Request $request, ProfessionalLicense $license): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $license->professionalProfile?->user_id === $user->id), 403);
        abort_unless(filled($license->document_path), 404);

        $isInline = $request->boolean('inline');
        $downloadName = 'licence-'.$license->registration_number.'.'.pathinfo($license->document_path, PATHINFO_EXTENSION);

        activity()
            ->causedBy($user)
            ->performedOn($license)
            ->log(($isInline ? 'Previewed' : 'Downloaded').' private licence document: '.$license->registration_number);

        return $isInline
            ? $this->storage->inline($license->document_path, $downloadName)
            : $this->storage->download($license->document_path, $downloadName);
    }
}
