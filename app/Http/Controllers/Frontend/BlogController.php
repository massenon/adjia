<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Admin\Blog;
use App\Models\Admin\BlogComment;
use App\Models\Admin\Tag;
use App\Models\SeoSetting;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));

        $query = Blog::with('tags')->latest();
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('fr_Title', 'like', $like)->orWhere('en_Title', 'like', $like)
                ->orWhere('fr_Description_Two', 'like', $like)->orWhere('en_Description_Two', 'like', $like));
        }
        if ($tag !== '') {
            $query->whereHas('tags', fn ($w) => $w->where('Tag', 'like', '%' . addcslashes(trim(json_encode($tag, JSON_UNESCAPED_UNICODE), '"'), '%_\\') . '%'));
        }

        $data['blogs'] = $query->paginate(6)->withQueryString();
        $data['recent_blogs'] = Blog::latest()->take(4)->get();
        $data['all_tags'] = Tag::get()->pluck('Tag')->flatten()->map(fn ($t) => trim((string) $t))->filter()->countBy()->sortDesc()->take(12)->keys();
        $data['search'] = $q;
        $data['active_tag'] = $tag;
        $seo = SeoSetting::where('slug', 'blog')->first();
        $data['title'] = optional($seo)->title;
        $data['description'] = optional($seo)->description;
        $data['keywords'] = optional($seo)->keywords;

        return view('front.pages.blog.blog', $data);
    }

    public function blogDetails($slug)
    {
        $blog = Blog::where('slug', $slug)->with('comments', 'author', 'tags')->firstOrFail();
        $data['blog'] = $blog;
        $data['comment'] = BlogComment::where('Blog_Id', $blog->id)->count('id');
        $data['previous_blog'] = Blog::where('id', '<', $blog->id)->orderBy('id', 'desc')->first();
        $data['next_blog'] = Blog::where('id', '>', $blog->id)->orderBy('id')->first();
        $data['recent_blogs'] = Blog::where('id', '!=', $blog->id)->latest()->take(4)->get();
        $data['related_blogs'] = $this->related($blog);
        $data['title'] = langConverter($blog->en_Title, $blog->fr_Title) ?: $blog->en_Title;
        $data['description'] = $blog->en_Title;
        $data['keywords'] = $blog->en_Title;

        return view('front.pages.blog.blog_details', $data);
    }

    /** Ancienne URL /blog/article/{id} : redirection permanente vers l'URL par slug. */
    public function legacy($id)
    {
        $blog = Blog::findOrFail($id);

        return redirect()->route('blog.details', $blog->slug, 301);
    }

    /** Articles liés : mêmes mots-clés d'abord, complétés par les plus récents. */
    private function related(Blog $blog)
    {
        $mine = $blog->tags->pluck('Tag')->flatten()->filter()->unique();
        $others = Blog::with('tags')->where('id', '!=', $blog->id)->latest()->get();
        $scored = $others->sortByDesc(fn ($b) => $b->tags->pluck('Tag')->flatten()->intersect($mine)->count())->values();

        return $scored->take(3);
    }
}
