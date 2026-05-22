<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Translation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TranslationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Translation::class);
    }

    public function getProgress(Project $project): int
    {
        $totalSources = count($project->getSources());
        if ($totalSources === 0) {
            return 0;
        }

        $translatedSources = 0;
        foreach ($project->getSources() as $source) {
            if (count($source->getTranslations()) > 0) {
                $translatedSources++;
            }
        }

        return (int) floor(($translatedSources / $totalSources) * 100);
    }
}
