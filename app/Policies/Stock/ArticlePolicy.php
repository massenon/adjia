<?php

namespace App\Policies\Stock;

use App\Models\Stock\Article;
use App\Models\User;

/** Un article ne se supprime que s'il n'a jamais eu de mouvement : sinon on le désactive (le journal reste cohérent). */
class ArticlePolicy
{
    public function delete(User $user, Article $article): bool
    {
        return $user->can('stock-delete') && ! $article->mouvements()->exists();
    }
}
