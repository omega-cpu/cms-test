<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ClientPage;
use Illuminate\Support\Str;

class PageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $pages = ClientPage::where('user_id', $request->user()->id)->latest()->get();
        $pages->each(function (ClientPage $page) {
            if (!$page->preview_token) {
                $page->preview_token = Str::random(40);
                $page->save();
            }
        });
        return response()->json($pages);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return response()->noContent();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'theme_id' => ['nullable', 'exists:themes,id'],
            'content_json' => ['nullable', 'array'],
        ]);

        $slug = Str::slug($data['title']).'-'.Str::random(6);
        $page = ClientPage::create([
            'user_id' => $request->user()->id,
            'theme_id' => $data['theme_id'] ?? null,
            'title' => $data['title'],
            'slug' => $slug,
            'content_json' => $data['content_json'] ?? null,
            'preview_token' => Str::random(40),
        ]);

        return response()->json($page, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ClientPage $client_page)
    {
        return response()->json($client_page);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return response()->noContent();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ClientPage $client_page)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'theme_id' => ['sometimes', 'nullable', 'exists:themes,id'],
            'content_json' => ['sometimes', 'array'],
            'color_overrides' => ['sometimes', 'array'],
            'is_published' => ['sometimes', 'boolean'],
            'is_in_menu' => ['sometimes', 'boolean'],
        ]);

        $client_page->fill($data);
        if (array_key_exists('is_published', $data)) {
            $client_page->published_at = $data['is_published'] ? now() : null;
        }
        if (!$client_page->preview_token) {
            $client_page->preview_token = Str::random(40);
        }
        $client_page->save();

        return response()->json($client_page);
    }

    public function menu(Request $request, ClientPage $client_page)
    {
        $data = $request->validate([
            'is_in_menu' => ['required', 'boolean'],
        ]);

        $client_page->is_in_menu = $data['is_in_menu'];
        $client_page->save();

        return response()->json([
            'id' => $client_page->id,
            'is_in_menu' => $client_page->is_in_menu,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, ClientPage $client_page)
    {
        $client_page->delete();
        return response()->noContent();
    }

    public function upload(Request $request, ClientPage $client_page)
    {
        $data = $request->validate([
            'logo' => ['sometimes', 'file', 'image', 'max:2048'],
            'background' => ['sometimes', 'file', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('logo')) {
            $client_page->logo_path = $request->file('logo')->store('logos', 'public');
        }
        if ($request->hasFile('background')) {
            $client_page->background_image_path = $request->file('background')->store('backgrounds', 'public');
        }
        if (!$client_page->preview_token) {
            $client_page->preview_token = Str::random(40);
        }
        $client_page->save();

        return response()->json($client_page);
    }
}
