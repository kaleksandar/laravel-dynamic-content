<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\FieldTypes\CollectionsField;
use DynamicContent\FieldTypes\EntriesField;
use DynamicContent\FieldTypes\UsersField;
use DynamicContent\Support\LinkManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class LinkController extends Controller
{
    /** Collections, entries or users to choose from in link fields. */
    public function index(Request $request, LinkManager $links): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([CollectionsField::KEY, EntriesField::KEY, UsersField::KEY])],
            'search' => ['nullable', 'string', 'max:255'],
            'collections' => ['nullable', 'array'],
            'collections.*' => ['integer'],
        ]);

        $search = trim($data['search'] ?? '');

        return response()->json(match ($data['type']) {
            CollectionsField::KEY => $links->browseCollections($search),
            UsersField::KEY => $links->browseUsers($search),
            default => $links->browseEntries($search, $data['collections'] ?? []),
        });
    }
}
