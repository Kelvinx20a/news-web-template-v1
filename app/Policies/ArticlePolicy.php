<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Article $article): bool
    {
        if ($user->isExternal()) {
            return $article->isOwnedBy($user);
        }

        if ($user->isAuthor()) {
            return $article->isOwnedBy($user)
                || ($user->author && (int) $article->author_id === (int) $user->author->id);
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->isActiveEditorialAccount();
    }

    public function update(User $user, Article $article): bool
    {
        return $this->view($user, $article);
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->canDeleteArticles() && $this->view($user, $article);
    }

    public function restore(User $user, Article $article): bool
    {
        return $user->isInternal() && $user->isAdmin();
    }

    public function forceDelete(User $user, Article $article): bool
    {
        return $user->isInternal() && $user->isAdmin();
    }
}
