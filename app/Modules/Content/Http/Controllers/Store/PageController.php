<?php

namespace App\Modules\Content\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Page;

class PageController extends Controller
{
    public function show(Page $page)
    {
        return view('store.page.show', compact('page'));
    }
}
