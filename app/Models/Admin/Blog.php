<?php

namespace App\Models\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    use HasFactory;
    protected $fillable=[
        'slug',
        'Small_Image',
        'Big_Image',
        'en_Title',
        'fr_Title',
        'en_Description_One',
        'fr_Description_One',
        'en_Description_Two',
        'fr_Description_Two',
        'user_id'
    ];
    protected $guarded = [];
    protected static function booted()
    {
        // Slug unique issu du titre (articles créés depuis l'admin compris).
        static::saving(function (Blog $blog) {
            if (!$blog->slug) {
                $base = \Illuminate\Support\Str::slug($blog->fr_Title ?: $blog->en_Title) ?: 'article';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->where('id', '!=', (int) $blog->id)->exists(); $i++) {
                    $slug = $base . '-' . $i;
                }
                $blog->slug = $slug;
            }
        });
    }

    public function tags()
    {
        return $this->hasMany(Tag::class, 'blog_id');
    }
    public function comments()
    {
        return $this->hasMany(\App\Models\Admin\BlogComment::class,'Blog_Id')->with('replies')->where('Parent_Id', 0);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
