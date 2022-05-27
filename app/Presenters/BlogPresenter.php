<?php

declare(strict_types=1);

namespace App\Presenters;

use App\Models\Database\Entity\BlogPost;

final class BlogPresenter extends BasePresenter
{

    public function actionDefault()
    {
        $this->template->blogPosts = $this->entityManager->getRepository(BlogPost::class)->findBy([], ['createdAt' => 'desc']);
    }

    public function actionDetail(string $slug)
    {
        $blogPost = $this->entityManager->getRepository(BlogPost::class)->findOneBy(['slug' => $slug]);

        if (!$blogPost) {
            $this->error();
        }

        $this->template->blogPost = $blogPost;
    }

}