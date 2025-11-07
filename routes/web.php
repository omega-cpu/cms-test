<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Admin\AdminController;
use App\Models\ClientPage;
use App\Models\PageView;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('index');
});

// UI pages
Route::get('/login', fn () => view('auth.login'))->name('login');
Route::get('/register', fn () => view('auth.register'))->name('register');
Route::get('/app/dashboard', fn () => view('client.dashboard'));
Route::get('/app/pages', fn () => view('client.pages.index'));
Route::get('/app/pages/manage', fn () => view('client.pages.manage'));
Route::get('/app/pages/{id}/edit', fn ($id) => view('client.pages.edit'));
Route::get('/admin', fn () => view('admin.summary'));
Route::get('/admin/clients', fn () => view('admin.clients'));

// (All API endpoints are now in routes/api.php to avoid CSRF)

// Public page display and tracking
Route::get('/page/{slug}', function (string $slug) {
    $page = ClientPage::where('slug', $slug)->where('is_published', true)->firstOrFail();

    $request = request();
    PageView::create([
        'client_page_id' => $page->id,
        'ip' => $request->ip(),
        'user_agent' => (string) $request->userAgent(),
        'visitor_hash' => hash('sha256', ($request->ip() ?? '').'|'.($request->userAgent() ?? '')),
        'session_id' => $request->session()->getId(),
        'referer' => $request->headers->get('referer'),
    ]);

    return view('public.page', ['page' => $page]);
});

Route::get('/preview/{token}', function (string $token) {
    $page = ClientPage::where('preview_token', $token)->firstOrFail();
    return view('public.page', ['page' => $page, 'preview' => true]);
});

// (Themes list moved to routes/api.php)
