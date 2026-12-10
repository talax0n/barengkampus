<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DriverProfile;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function show(Request $request, string $type, int $id): Response
    {
        [$ownerId, $path] = match ($type) {
            'sim', 'ktm' => (fn ($p) => [$p->user_id, $p->{$type.'_path'}])(DriverProfile::findOrFail($id)),
            'stnk' => (fn ($v) => [$v->user_id, $v->stnk_path])(Vehicle::findOrFail($id)),
            default => abort(404),
        };

        abort_unless($request->user()->id === $ownerId || $request->user()->isAdmin(), 403);

        return Document::findOrFail($path)->toResponse();
    }
}
