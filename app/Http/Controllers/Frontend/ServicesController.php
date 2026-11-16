<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Category;

class ServicesController extends Controller
{
    public function index()
    {
        $data['categories'] = Category::where('Status', 1)->orderBy('id')->take(8)->get();
        return view('front.pages.services.index', $data);
    }
}
