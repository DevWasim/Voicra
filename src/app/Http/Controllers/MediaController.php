<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * Stream media from private storage to authenticated users.
     */
    public function stream(Request $request, string $path)
    {
        // Simple security: only auth users can fetch media
        if (!auth()->check()) {
            abort(403);
        }

        $disk = Storage::disk('s3');
        if (!$disk->exists($path)) {
            abort(404, 'File not found');
        }

        // Return the file streaming response, which handles mime-types automatically
        return $disk->response($path);
    }
}
