<?php

namespace Geremp\Blog\Http\Controllers\Api;

use Geremp\Blog\Services\MediaStore;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    /** Envia uma imagem (multipart "file") ou pede para baixar de uma URL ("url"). */
    public function store(Request $request, MediaStore $media)
    {
        if ($request->hasFile('file')) {
            $path = $media->storeUpload($request->file('file'));
        } elseif (is_string($request->input('url')) && $request->input('url') !== '') {
            $path = $media->storeFromUrl($request->input('url'));
        } else {
            throw ValidationException::withMessages(['file' => 'Envie o arquivo em "file" ou o endereço em "url".']);
        }

        return response()->json([
            'path' => $path, // use em cover_image ao criar/editar o post
            'url' => $media->url($path), // use dentro do Markdown: ![texto](url)
        ], 201);
    }
}
