<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\FieldTypes\MarkdownField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MarkdownController extends Controller
{
    /** HTML preview for the Markdown editor. */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate(['markdown' => ['nullable', 'string', 'max:500000']]);

        return response()->json(['html' => MarkdownField::toHtml($data['markdown'] ?? '')]);
    }
}
