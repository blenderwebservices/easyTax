<?php

namespace App\Http\Controllers;

use App\Models\DocumentoFiscal;
use App\Services\DocumentoFiscalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoFiscalController extends Controller
{
    public function descargar(
        Request $request,
        string $tipo,
        string $folio,
        DocumentoFiscalService $documentoService
    ): StreamedResponse {
        $documento = $this->resolverUltimoDocumentoValido($request, $tipo, $folio, $documentoService);

        return Storage::disk('local')->download(
            $documento->archivo_path,
            $documento->archivo_nombre,
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]
        );
    }

    public function vista(
        Request $request,
        string $tipo,
        string $folio,
        DocumentoFiscalService $documentoService
    ): View {
        $documento = $this->resolverUltimoDocumentoValido($request, $tipo, $folio, $documentoService);

        return view('sat.documento-fiscal', [
            'documento' => $documento,
            'snapshot' => $documento->datos_snapshot ?? [],
        ]);
    }

    private function resolverUltimoDocumentoValido(
        Request $request,
        string $tipo,
        string $folio,
        DocumentoFiscalService $documentoService
    ): DocumentoFiscal {
        $user = $request->user();
        if ($user === null || ! DocumentoFiscal::esTipoValido($tipo)) {
            abort(404);
        }

        $documento = $documentoService->obtenerUltimo($user, $tipo);

        if ($documento === null || ! hash_equals($documento->folio, $folio)) {
            abort(404);
        }

        return $documento;
    }
}
