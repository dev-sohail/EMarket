<?php

use App\Models\Enquiry;
use App\Modules\Content\Http\Controllers\Admin\BlogPostController;
use App\Modules\Content\Http\Controllers\Admin\EnquiryController;
use App\Modules\Content\Http\Controllers\Admin\FaqController;
use App\Modules\Content\Http\Controllers\Admin\MediaController;
use App\Modules\Content\Http\Controllers\Admin\PageController;
use App\Modules\Content\Http\Controllers\Admin\PopupController;
use App\Modules\Content\Http\Controllers\Admin\ReviewController;
use App\Modules\Content\Http\Controllers\Ajax\ReviewController as AjaxReviewController;
use App\Modules\Content\Http\Controllers\Store\BlogController;
use App\Modules\Content\Http\Controllers\Store\FaqController as StoreFaqController;
use App\Modules\Content\Http\Controllers\Store\PageController as StorePageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | Content Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by ContentModuleServiceProvider::boot(). Storefront routes are
 | declared before the generic /{page} catch-all in routes/web.php so /blog,
 | /faq and /contact are never shadowed by a CMS page slug.
 |
 */

Route::middleware('web')->group(function () {
    // Storefront: Blog, FAQ, Contact and CMS pages
    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

    Route::get('/contact', fn () => view('store.pages.contact'))->name('store.contact');
    Route::post('/contact', function (Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        Enquiry::create($validated);

        return back()->with('success', 'Thank you! Your message has been sent.');
    })->middleware('throttle:5,1')->name('store.contact.submit');

    Route::get('/faq', [StoreFaqController::class, 'index'])->name('faq');

    // Public page routes (resolved by slug, placed after all specific routes)
    Route::get('/{page}', [StorePageController::class, 'show'])->name('page.show')->whereIn('page', [
        'about-us', 'terms', 'privacy-policy', 'delivery-info', 'return-policy',
    ]);

    Route::middleware(['auth:admin', 'admin'])->prefix('admin')->group(function () {
        // Reviews
        Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews.index');
        Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('admin.reviews.reject');
        Route::post('/reviews/toggle-front', [ReviewController::class, 'toggleFront'])->name('admin.reviews.toggleFront');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('admin.reviews.destroy');

        // Pages
        Route::resource('pages', PageController::class)->names([
            'index' => 'admin.pages.index',
            'create' => 'admin.pages.create',
            'store' => 'admin.pages.store',
            'edit' => 'admin.pages.edit',
            'update' => 'admin.pages.update',
            'destroy' => 'admin.pages.destroy',
        ])->except('show');
        Route::patch('/pages/{page}/toggle-status', [PageController::class, 'toggleStatus'])->name('admin.pages.toggleStatus');

        // FAQs
        Route::resource('faqs', FaqController::class)->names([
            'index' => 'admin.faqs.index',
            'create' => 'admin.faqs.create',
            'store' => 'admin.faqs.store',
            'edit' => 'admin.faqs.edit',
            'update' => 'admin.faqs.update',
            'destroy' => 'admin.faqs.destroy',
        ])->except('show');
        Route::patch('/faqs/{faq}/toggle-status', [FaqController::class, 'toggleStatus'])->name('admin.faqs.toggleStatus');

        // Enquiries
        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('admin.enquiries.index');
        Route::get('/enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('admin.enquiries.show');
        Route::put('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('admin.enquiries.update');
        Route::delete('/enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('admin.enquiries.destroy');

        // Media Center
        Route::get('/media/picker', [MediaController::class, 'picker'])->name('admin.media.picker');
        Route::resource('media', MediaController::class)->names([
            'index' => 'admin.media.index', 'create' => 'admin.media.create',
            'store' => 'admin.media.store', 'edit' => 'admin.media.edit',
            'update' => 'admin.media.update', 'destroy' => 'admin.media.destroy',
        ])->parameters(['media' => 'media'])->except('show');
        Route::get('/media/{media}/download', [MediaController::class, 'download'])->name('admin.media.download');
        Route::patch('/media/{media}/toggle-status', [MediaController::class, 'toggleStatus'])->name('admin.media.toggleStatus');
        Route::delete('/media/bulk-destroy', [MediaController::class, 'bulkDestroy'])->name('admin.media.bulkDestroy');

        // Popups
        Route::patch('/popups/reorder', [PopupController::class, 'reorder'])->name('admin.popups.reorder');
        Route::resource('popups', PopupController::class)->names([
            'index' => 'admin.popups.index',
            'create' => 'admin.popups.create',
            'store' => 'admin.popups.store',
            'edit' => 'admin.popups.edit',
            'update' => 'admin.popups.update',
            'destroy' => 'admin.popups.destroy',
        ])->except('show');
        Route::patch('/popups/{popup}/toggle-status', [PopupController::class, 'toggleStatus'])->name('admin.popups.toggleStatus');

        // Blogs
        Route::resource('blogs', BlogPostController::class)->names([
            'index' => 'admin.blogs.index',
            'create' => 'admin.blogs.create',
            'store' => 'admin.blogs.store',
            'show' => 'admin.blogs.show',
            'edit' => 'admin.blogs.edit',
            'update' => 'admin.blogs.update',
            'destroy' => 'admin.blogs.destroy',
        ])->parameters(['blogs' => 'blogPost']);
        Route::patch('/blogs/{blogPost}/toggle-show-on-site', [BlogPostController::class, 'toggleShowOnSite'])->name('admin.blogs.toggle-show-on-site');
        Route::patch('/blogs/{blogPost}/toggle-featured', [BlogPostController::class, 'toggleFeatured'])->name('admin.blogs.toggle-featured');
        Route::get('/blogs/settings', [BlogPostController::class, 'settings'])->name('admin.blogs.settings');
        Route::put('/blogs/settings', [BlogPostController::class, 'updateSettings'])->name('admin.blogs.settings.update');
    });

    Route::middleware('throttle:60,1')->prefix('ajax')->group(function () {
        // Review Routes
        Route::post('/reviews', [AjaxReviewController::class, 'store'])->name('ajax.reviews.store');
    });
});
