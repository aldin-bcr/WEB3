<?php

namespace App\Entity;

use App\Repository\TranslationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TranslationRepository::class)]
class Translation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private string $targetLanguage;

    #[ORM\Column(type: 'text')]
    private string $content;

    #[ORM\Column(type: 'text')]
    private string $translatedContent;

    #[ORM\ManyToOne(targetEntity: Source::class, inversedBy: 'translations')]
    private Source $source;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'translations')]
    private User $translator;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTranslatedContent(): string
    {
        return $this->translatedContent;
    }

    public function setTranslatedContent(string $translatedContent): self
    {
        $this->translatedContent = $translatedContent;

        return $this;
    }

    public function getTargetLanguage(): string
    {
        return $this->targetLanguage;
    }

    public function setTargetLanguage(string $targetLanguage): self
    {
        $this->targetLanguage = $targetLanguage;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getSource(): Source
    {
        return $this->source;
    }

    public function setSource(?Source $source): self
    {
        $this->source = $source;

        return $this;
    }

    public function getTranslator(): User
    {
        return $this->translator;
    }

    public function setTranslator(User $translator): self
    {
        $this->translator = $translator;

        return $this;
    }
}