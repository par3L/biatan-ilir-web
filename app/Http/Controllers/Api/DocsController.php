<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\OpenApi;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * self-hosted api documentation (srs nf-07 — no third-party cdn).
 *
 * the OpenAPI document is served as json for tooling (postman, insomnia, code
 * generators), and rendered by a fully self-contained interactive page — no
 * external scripts, styles or fonts — at `/api/docs`.
 */
class DocsController extends Controller
{
    /**
     * the OpenAPI 3.1 document.
     */
    public function spec(): JsonResponse
    {
        return response()->json(OpenApi::document(), options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * the interactive documentation page.
     */
    public function page(): View
    {
        return view('api.docs', ['specUrl' => route('api.openapi')]);
    }
}
