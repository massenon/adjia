<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Blog;
use App\Models\Admin\BlogComment;
use App\Models\SeoSetting;

class BlogController extends Controller
{
    public function index()
    {
        $data['blogs'] = Blog::with('tags')->latest()->paginate(6);
        $data['recent_blogs'] = Blog::latest()->take(4)->get();
        $seo = SeoSetting::where('slug', 'blog')->first();
        $data['title'] = optional($seo)->title;
        $data['description'] = optional($seo)->description;
        $data['keywords'] = optional($seo)->keywords;
        return view('front.pages.blog.blog', $data);
    }

    public function blogDetails($id)
    {
        $blog = Blog::where('id', $id)->with('comments', 'author', 'tags')->firstOrFail();
        $data['blog'] = $blog;
        $data['comment'] = BlogComment::where('Blog_Id', $id)->count('id');
        $data['previous_blog'] = Blog::where('id', '<', $blog->id)->orderBy('id', 'desc')->first();
        $data['next_blog'] = Blog::where('id', '>', $blog->id)->orderBy('id')->first();
        $data['recent_blogs'] = Blog::where('id', '!=', $blog->id)->latest()->take(4)->get();
        $data['title'] = langConverter($blog->en_Title, $blog->fr_Title) ?: $blog->en_Title;
        $data['description'] = $blog->en_Title;
        $data['keywords'] = $blog->en_Title;
        return view('front.pages.blog.blog_details', $data);
    }
}
