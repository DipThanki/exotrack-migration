<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use Illuminate\Http\Request;
use App\Models\Galleries;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class DocumentController extends ResponseController
{
    /**
     * Change document name using document ID
     * Updates the original_name field in galleries table
     */
    public function changeDocumentName(Request $request)
    {
        // Validate the request
        $this->directValidation([
            'document_id' => ['required', 'uuid', Rule::exists('galleries', 'id')],
            'new_name' => ['required', 'string', 'max:255'],
        ]);

        $gallery = Galleries::find($request->document_id);
        if ($gallery) {
            $gallery->original_name = $request->new_name ?? '';
            $gallery->save();
            return ResponseHelper::send(200, __('api.success'));
        }
        return ResponseHelper::send(404, __('api.error_file_not_found'));
    }
}
