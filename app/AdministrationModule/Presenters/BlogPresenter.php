<?php

declare(strict_types=1);

namespace App\AdministrationModule\Presenters;

use App\Models\Database\Entity\BlogPost;
use App\Models\Database\EntityManager;
use Nette\Application\UI\Form;
use Nette\DI\Attributes\Inject;
use Nette\Utils\ArrayHash;

final class BlogPresenter extends BasePresenter
{

    use LoggedInPresenter;

    #[Inject]
    public EntityManager $entityManager;

    public function beforeRender()
    {
        parent::beforeRender();
        $this->template->active = 'blog';
    }

    public function renderDefault()
    {
        $this->template->blogPosts = $this->entityManager->getRepository(BlogPost::class)->findBy([], ['createdAt' => 'desc']);
    }

    public function renderDetail(?int $id)
    {
        if ($id) {
            $blogPost = $this->entityManager->getRepository(BlogPost::class)->find($id);

            $this['edit']->setDefaults([
                'id' => $id,
                'slug' => $blogPost->getSlug(),
                'title' => $blogPost->getTitle(),
                'content' => $blogPost->getContent()
            ]);
        }
    }

    public function handleCreate()
    {
        $blogPost = new BlogPost();
        $this->entityManager->persist($blogPost);
        $this->entityManager->flush();

        $this->redirect('detail', ['id' => $blogPost->getId()]);
    }

    public function handleDelete(int $id)
    {
        $blogPost = $this->entityManager->getRepository(BlogPost::class)->find($id);
        $this->entityManager->remove($blogPost);
        $this->entityManager->flush();

        $this->redirect('default');
    }

    protected function createComponentEdit(): Form
    {
        $form = new Form();

        $form->addHidden('id');

        $form->addText('slug', 'URL')
            ->setRequired();

        $form->addText('title', 'Title')
            ->setRequired();

        $form->addTextArea('content', 'Content');

        $form->onSuccess[] = [$this, 'editSubmitted'];
        return $form;
    }

    public function editSubmitted(Form $form, ArrayHash $values): void
    {
        if ($values->id) {
            $blogPost = $this->entityManager->getRepository(BlogPost::class)->find($values->id);
        } else {
            $blogPost = new BlogPost();
            $this->entityManager->persist($blogPost);
        }

        $blogPost->setSlug($values->slug);
        $blogPost->setTitle($values->title);
        $blogPost->setContent($values->content);

        $this->entityManager->flush();
        $this->redirect('this');
    }

}