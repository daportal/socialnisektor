<?php

declare(strict_types=1);

namespace App\Models\Database\Entity;

use App\Models\Database\Entity\Attributes\TCreatedAt;
use App\Models\Database\Entity\Attributes\TId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class BlogPost extends AbstractEntity
{

    use TId;
    use TCreatedAt;

    #[ORM\Column(type: "string", length: 255, unique: true, nullable: false)]
    private string $slug;

    #[ORM\Column(type: "string", length: 255, nullable: false)]
    private string $title;

    #[ORM\Column(type: "text", nullable: false)]
    private string $content;

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): BlogPost
    {
        $this->slug = strtolower($slug);
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): BlogPost
    {
        $this->title = $title;
        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): BlogPost
    {
        $this->content = $content;
        return $this;
    }

}