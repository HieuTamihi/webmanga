<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

use App\Http\Controllers\Front\MangaController as FrontManga;

Route::get('/', [FrontManga::class, 'index'])->name('home');
Route::get('/dashboard', [FrontManga::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

// Public site routes
Route::get('/manga/{manga}', [FrontManga::class, 'show'])->name('manga.show');
Route::get('/manga/{manga}/chapter/{chapter}', [FrontManga::class, 'read'])->scopeBindings()->name('manga.read');
Route::post('/manga/{manga}/comments', [\App\Http\Controllers\Front\CommentController::class, 'store'])
    ->middleware('throttle:6,1')->name('comments.store');
Route::get('/binh-luan/{comment}', [\App\Http\Controllers\Front\CommentController::class, 'show'])->name('comments.show');
Route::get('/gioi-thieu', [FrontManga::class, 'about'])->name('about');
Route::get('/chinh-sach-bao-mat', [FrontManga::class, 'privacy'])->name('privacy');
Route::get('/thong-bao', [\App\Http\Controllers\Front\NoticeController::class, 'index'])->name('notices');
Route::get('/search', [FrontManga::class, 'search'])->name('search');

// Admin routes
Route::middleware(['auth', 'admin', 'form.json'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    // Settings
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

    // About page
    Route::get('/about', [\App\Http\Controllers\Admin\AboutController::class, 'edit'])->name('about.edit');
    Route::put('/about', [\App\Http\Controllers\Admin\AboutController::class, 'update'])->name('about.update');

    // Privacy policy
    Route::get('/privacy', [\App\Http\Controllers\Admin\PrivacyController::class, 'edit'])->name('privacy.edit');
    Route::put('/privacy', [\App\Http\Controllers\Admin\PrivacyController::class, 'update'])->name('privacy.update');

    // Announcements
    Route::resource('announcements', \App\Http\Controllers\Admin\AnnouncementController::class)->only('index', 'store', 'destroy');

    // Google Drive
    Route::get('/drive/connect', [\App\Http\Controllers\Admin\GoogleDriveController::class, 'connect'])->name('drive.connect');
    Route::get('/drive/callback', [\App\Http\Controllers\Admin\GoogleDriveController::class, 'callback'])->name('drive.callback');
    Route::put('/drive/script', [\App\Http\Controllers\Admin\GoogleDriveController::class, 'script'])->name('drive.script');
    Route::delete('/drive', [\App\Http\Controllers\Admin\GoogleDriveController::class, 'disconnect'])->name('drive.disconnect');

    // Comments
    Route::resource('comments', \App\Http\Controllers\Admin\CommentController::class)->only('index', 'destroy');

    // Genres
    Route::resource('genres', \App\Http\Controllers\GenreController::class)->names('genres');

    // Mangas
    Route::resource('mangas', \App\Http\Controllers\MangaController::class)->names('mangas');

    // Upload chapters from an image folder
    Route::controller(\App\Http\Controllers\Admin\ChapterUploadController::class)
        ->prefix('mangas/{manga}/upload')->name('upload.')->scopeBindings()->group(function () {
            Route::get('/', 'create')->name('create');
            Route::post('/', 'start')->name('start');
            Route::post('/{chapter}/pages', 'page')->name('page');
            Route::post('/{chapter}/finish', 'finish')->name('finish');
        });

    // Chapters
    Route::resource('mangas.chapters', \App\Http\Controllers\ChapterController::class)
        ->scoped()
        ->names('chapters');
});
