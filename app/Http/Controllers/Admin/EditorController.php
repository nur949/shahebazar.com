<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EditorController extends Controller
{
    // Image drops/uploads from the rich text editor land here.
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:4096',
        ]);

        return response()->json(['location' => media(\App\Support\Uploader::store($request->file('file'), 'editor'))]);
    }
}
