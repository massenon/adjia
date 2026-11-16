<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AddSlugToBlogsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('blogs', 'slug')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('id');
            });
        }

        // Rattrapage : un slug unique par article, issu du titre.
        $used = [];
        foreach (DB::table('blogs')->orderBy('id')->get(['id', 'slug', 'fr_Title', 'en_Title']) as $blog) {
            $base = Str::slug($blog->slug ?: ($blog->fr_Title ?: $blog->en_Title)) ?: 'article';
            $slug = $base;
            for ($i = 2; isset($used[$slug]); $i++) {
                $slug = $base . '-' . $i;
            }
            $used[$slug] = true;
            DB::table('blogs')->where('id', $blog->id)->update(['slug' => $slug]);
        }

        Schema::table('blogs', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down()
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
}
