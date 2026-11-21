<?php

namespace App\DataFixtures;

use App\Entity\Series;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class SeriesFixture extends Fixture implements FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        $existing = $manager->getRepository(Series::class)->findOneBy(['name' => 'Visiting Speaker']);
        if ($existing === null) {
            $manager->persist(new Series(null, 'Visiting Speaker'));
            $manager->flush();
        }
    }

    public static function getGroups(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
