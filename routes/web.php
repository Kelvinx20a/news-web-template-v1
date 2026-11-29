<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TagController as PublicTagController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\AdClickController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\BreakingNewsController;
use App\Http\Controllers\Admin\ChannelController as AdminChannelController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UndoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController as AdminVideoController;

Route::get('/', HomeController::class)->name('home');
Route::get('/kanal/{slug}', [ChannelController::class, 'show'])->name('channel.show');
Route::get('/berita/{slug}', [ArticleController::class, 'show'])->name('article.show');
Route::get('/video', [VideoController::class, 'index'])->name('video.index');
Route::get('/video/{video:slug}', [VideoController::class, 'show'])->name('video.show');
Route::get('/cari', SearchController::class)->name('search');
Route::get('/tag/{slug}', [PublicTagController::class, 'show'])->name('tag.show');
Route::get('/lokale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');
Route::get('/iklan/{ad}/klik', AdClickController::class)->name('ad.click');
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/admin', DashboardController::class)->middleware(['auth', 'active', 'role:admin,editor,author'])->name('admin.dashboard');
Route::middleware(['auth', 'active', 'role:admin,editor,author'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/artikel', [AdminArticleController::class, 'index'])->name('articles.index');
    Route::get('/artikel/buat', [AdminArticleController::class, 'create'])->name('articles.create');
    Route::post('/artikel', [AdminArticleController::class, 'store'])->name('articles.store');
    Route::get('/artikel/{article}/ubah', [AdminArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/artikel/{article}', [AdminArticleController::class, 'update'])->name('articles.update');
    Route::delete('/artikel/kosongkan', [AdminArticleController::class, 'clear'])->name('articles.clear');
    Route::match(['post', 'delete'], '/artikel/bulk', [AdminArticleController::class, 'bulkDestroy'])->name('articles.bulkDestroy');
    Route::delete('/artikel/{article}', [AdminArticleController::class, 'destroy'])->name('articles.destroy');
    Route::post('/artikel/{article}/pulihkan', [AdminArticleController::class, 'restore'])->withTrashed()->name('articles.restore');
    Route::post('/artikel/{article}/status/{status}', [AdminArticleController::class, 'transition'])->whereIn('status', ['draft', 'review', 'published', 'archived'])->name('articles.transition');
    Route::put('/akun', [AccountController::class, 'update'])->name('account.update');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/pulihkan/{token}', [UndoController::class, 'restore'])->name('undo.restore');
    Route::post('/media/upload', [MediaController::class, 'store'])->name('media.upload');

    // Modul redaksi internal: tidak tersedia untuk akun eksternal.
    Route::middleware('internal')->group(function () {
        Route::get('/breaking-news', [BreakingNewsController::class, 'index'])->name('breaking-news.index');
        Route::post('/breaking-news', [BreakingNewsController::class, 'store'])->name('breaking-news.store');
        Route::put('/breaking-news/{item}', [BreakingNewsController::class, 'update'])->name('breaking-news.update');
        Route::delete('/breaking-news', [BreakingNewsController::class, 'clear'])->name('breaking-news.clear');
        Route::match(['post', 'delete'], '/breaking-news/bulk', [BreakingNewsController::class, 'bulkDestroy'])->name('breaking-news.bulkDestroy');
        Route::delete('/breaking-news/{item}', [BreakingNewsController::class, 'destroy'])->name('breaking-news.destroy');
        Route::post('/breaking-news/{item}/urutan', [BreakingNewsController::class, 'move'])->name('breaking-news.move');

        Route::middleware('role:admin,editor')->group(function () {
            Route::post('/kategori', [AdminChannelController::class, 'store'])->name('channels.store');
            Route::delete('/kategori/{channel}', [AdminChannelController::class, 'destroy'])->name('channels.destroy');
            Route::post('/kata-kunci', [TagController::class, 'store'])->name('tags.store');
            Route::delete('/kata-kunci/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

            Route::get('/iklan', [AdController::class, 'index'])->name('ads.index');
            Route::get('/iklan/buat', [AdController::class, 'create'])->name('ads.create');
            Route::post('/iklan', [AdController::class, 'store'])->name('ads.store');
            Route::get('/iklan/{ad}/ubah', [AdController::class, 'edit'])->name('ads.edit');
            Route::put('/iklan/{ad}', [AdController::class, 'update'])->name('ads.update');
            Route::delete('/iklan/kosongkan', [AdController::class, 'clear'])->name('ads.clear');
            Route::match(['post', 'delete'], '/iklan/bulk', [AdController::class, 'bulkDestroy'])->name('ads.bulkDestroy');
            Route::delete('/iklan/{ad}', [AdController::class, 'destroy'])->name('ads.destroy');
            Route::post('/iklan/{ad}/status', [AdController::class, 'toggle'])->name('ads.toggle');

            Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');
            Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
            Route::get('/laporan/cetak', [ReportController::class, 'print'])->name('reports.print');

            Route::get('/video', [AdminVideoController::class, 'index'])->name('videos.index');
            Route::get('/video/buat', [AdminVideoController::class, 'create'])->name('videos.create');
            Route::post('/video', [AdminVideoController::class, 'storeVideo'])->name('videos.store');
            Route::get('/video/{video}/ubah', [AdminVideoController::class, 'edit'])->name('videos.edit');
            Route::put('/video/{video}', [AdminVideoController::class, 'updateVideo'])->name('videos.update');
            Route::delete('/video/kosongkan', [AdminVideoController::class, 'clear'])->name('videos.clear');
            Route::match(['post', 'delete'], '/video/bulk', [AdminVideoController::class, 'bulkDestroy'])->name('videos.bulkDestroy');
            Route::delete('/video/{video}', [AdminVideoController::class, 'destroyVideo'])->name('videos.destroy');
            Route::post('/video/kategori', [AdminVideoController::class, 'storeCategory'])->name('video-categories.store');
            Route::put('/video/kategori/{videoCategory}', [AdminVideoController::class, 'updateCategory'])->name('video-categories.update');
            Route::delete('/video/kategori/{videoCategory}', [AdminVideoController::class, 'destroyCategory'])->name('video-categories.destroy');
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
            Route::get('/pengguna/{user}', [UserController::class, 'edit'])->name('users.edit');
            Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
            Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
            Route::match(['post', 'delete'], '/pengguna/bulk', [UserController::class, 'bulkDestroy'])->name('users.bulkDestroy');
            Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

            Route::get('/aktivitas', [ActivityLogController::class, 'index'])->name('activity.index');
            Route::get('/aktivitas/{activity_log}', [ActivityLogController::class, 'show'])->name('activity.show');
        });
    });
});
