<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\CompanyStory;
use App\Models\Admin\ImageGallery;
use App\Models\Admin\Testimonial;
use App\Models\SeoSetting;

class AboutUsController extends Controller
{
    public function aboutUs()
    {
        $data['image_gallery'] = ImageGallery::latest()->take(8)->get();
        $data['company_stories'] = CompanyStory::orderBy('Year')->get();
        $data['testimonials'] = Testimonial::latest()->get();
        $seo = SeoSetting::where('slug', 'about-us')->first();
        $data['title'] = optional($seo)->title;
        $data['description'] = optional($seo)->description;
        $data['keywords'] = optional($seo)->keywords;
        return view('front.pages.aboutus.index', $data);
    }
}
