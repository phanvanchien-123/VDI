<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class TagController extends Controller
{
    /**
     * Display the tags page.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $viewType = $request->get('view_type', 'list');
        $perPage = $request->get('per_page', 15);
        $page = $request->get('page', 1);

        $tagsQuery = Tag::query();
        
        if ($search) {
            $tagsQuery->searchByName($search);
        }
        
        $tagsPaginated = $tagsQuery->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

        // Format response
        $tagsFormatted = $tagsPaginated->map(function ($tag) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'description' => $tag->description,
                'color_hex' => $tag->color_hex,
                'color_with_hash' => $tag->color_with_hash,
                'file_count' => $tag->file_count,
                'folder_count' => $tag->folder_count,
                'total_usage_count' => $tag->total_usage_count,
                'created_at' => $tag->created_at,
                'metadata' => $tag->metadata,
            ];
        });

        return Inertia::render('tags', [
            'tags' => $tagsFormatted,
            'total_tags' => $tagsPaginated->total(),
            'search' => $search,
            'view_type' => $viewType,
            'pagination' => [
                'current_page' => $tagsPaginated->currentPage(),
                'last_page' => $tagsPaginated->lastPage(),
                'per_page' => $tagsPaginated->perPage(),
                'total' => $tagsPaginated->total(),
                'from' => $tagsPaginated->firstItem(),
                'to' => $tagsPaginated->lastItem(),
                'prev_page_url' => $tagsPaginated->previousPageUrl(),
                'next_page_url' => $tagsPaginated->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Store a newly created tag.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tags')->where(function ($query) {
                    return $query->whereRaw('lower(name) = ?', [strtolower(request('name'))]);
                }),
            ],
            'description' => 'nullable|string|max:1000',
            'color_hex' => 'nullable|string|regex:/^[0-9A-Fa-f]{6}$/',
            'metadata' => 'nullable|array',
        ]);

        $tag = Tag::create([
            'name' => trim($request->get('name')),
            'name_normalized' => Str::ascii(trim($request->get('name'))),
            'description' => $request->get('description'),
            'color_hex' => $request->get('color_hex'),
            'metadata' => $request->get('metadata', []),
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Tag created successfully');
    }

    /**
     * Update the specified tag.
     */
    public function update(Request $request, $id)
    {
        $tag = Tag::find($id);
        if (!$tag) {
            abort(404, 'Tag not found');
        }

        $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('tags')->where(function ($query) use ($id) {
                    return $query->whereRaw('lower(name) = ?', [strtolower(request('name'))])
                                 ->where('id', '!=', $id);
                }),
            ],
            'description' => 'nullable|string|max:1000',
            'color_hex' => 'nullable|string|regex:/^[0-9A-Fa-f]{6}$/',
            'metadata' => 'nullable|array',
        ]);

        if ($request->has('name')) {
            $tag->name = trim($request->get('name'));
            $tag->name_normalized = Str::ascii(trim($request->get('name')));
        }
        
        if ($request->has('description')) {
            $tag->description = $request->get('description');
        }
        
        if ($request->has('color_hex')) {
            $tag->color_hex = $request->get('color_hex');
        }
        
        if ($request->has('metadata')) {
            $tag->metadata = $request->get('metadata');
        }

        $tag->save();

        return back()->with('success', 'Tag updated successfully');
    }

    /**
     * Remove the specified tag.
     */
    public function destroy($id)
    {
        $tag = Tag::find($id);
        if (!$tag) {
            abort(404, 'Tag not found');
        }

        $tagName = $tag->name;
        $tag->delete();

        return back()->with('success', "Tag '{$tagName}' deleted successfully");
    }

    /**
     * Search tags.
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        $tags = Tag::searchByName($query)
            ->limit(20)
            ->get();

        $results = $tags->map(function ($tag) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'description' => $tag->description,
                'color_hex' => $tag->color_hex,
                'color_with_hash' => $tag->color_with_hash,
                'file_count' => $tag->file_count,
                'folder_count' => $tag->folder_count,
                'total_usage_count' => $tag->total_usage_count,
                'created_at' => $tag->created_at,
            ];
        });

        return response()->json([
            'query' => $query,
            'results' => $results,
            'total' => $results->count(),
        ]);
    }
}