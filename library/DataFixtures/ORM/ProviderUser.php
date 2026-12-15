<?php

namespace DataFixtures\ORM;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Ivoz\Provider\Domain\Model\User\User;

class ProviderUser extends Fixture implements DependentFixtureInterface
{
    use \DataFixtures\FixtureHelperTrait;

    public function __construct(
        private string $password
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function load(ObjectManager $manager)
    {
        $fixture = $this;
        $password = $this->password;
        $this->disableLifecycleEvents($manager);
        $manager->getClassMetadata(User::class)->setIdGeneratorType(ClassMetadata::GENERATOR_TYPE_NONE);

        $item1 = $this->createEntityInstance(User::class);
        (function () use ($fixture, $password) {
            $this->setName("Alice");
            $this->setLastname("Allison");
            $this->setEmail("alice@democompany.com");
            $this->setPass($password);
            $this->setDoNotDisturb(false);
            $this->setIsBoss(false);
            $this->setActive(true);
            $this->setMaxCalls(1);
            $this->setGsQRCode(false);
            $this->setCompany($fixture->getReference('_reference_ProviderCompany1'));
            $this->setTransformationRuleSet($fixture->getReference('_reference_ProviderTransformationRuleSet70'));
            $this->setTerminal($fixture->getReference('_reference_ProviderTerminal1'));
            $this->setOutgoingDdi($fixture->getReference('_reference_ProviderDdi3'));
            $this->setTimezone($fixture->getReference('_reference_ProviderTimezone145'));
            $this->setLocation($fixture->getReference('_reference_ProviderLocation1'));
            $this->setUseDefaultLocation(true);
        })->call($item1);

        $this->addReference('_reference_ProviderUser1', $item1);
        $this->sanitizeEntityValues($item1);
        $manager->persist($item1);

        $item2 = $this->createEntityInstance(User::class);
        (function () use ($fixture, $password) {
            $this->setName("Bob");
            $this->setLastname("Bobson");
            $this->setEmail("bob@democompany.com");
            $this->setPass($password);
            $this->setDoNotDisturb(false);
            $this->setIsBoss(true);
            $this->setActive(true);
            $this->setMaxCalls(1);
            $this->setGsQRCode(false);
            $this->setBossAssistant(
                $fixture->getReference('_reference_ProviderUser1')
            );
            $this->setCompany($fixture->getReference('_reference_ProviderCompany1'));
            $this->setTransformationRuleSet($fixture->getReference('_reference_ProviderTransformationRuleSet70'));
            $this->setTerminal($fixture->getReference('_reference_ProviderTerminal2'));
            $this->setLocation($fixture->getReference('_reference_ProviderLocation1'));
            $this->setTimezone($fixture->getReference('_reference_ProviderTimezone145'));
            $this->setUseDefaultLocation(false);
        })->call($item2);

        $this->addReference('_reference_ProviderUser2', $item2);
        $this->sanitizeEntityValues($item2);
        $manager->persist($item2);

        $item3 = $this->createEntityInstance(User::class);
        (function () use ($fixture, $password) {
            $this->setName("Joe");
            $this->setLastname("Doe");
            $this->setEmail("joe@democompany.com");
            $this->setPass($password);
            $this->setDoNotDisturb(false);
            $this->setIsBoss(true);
            $this->setActive(true);
            $this->setMaxCalls(1);
            $this->setGsQRCode(false);
            $this->setBossAssistant(
                $fixture->getReference('_reference_ProviderUser1')
            );
            $this->setCompany($fixture->getReference('_reference_ProviderCompany1'));
            $this->setTransformationRuleSet($fixture->getReference('_reference_ProviderTransformationRuleSet70'));
            $this->setTerminal($fixture->getReference('_reference_ProviderTerminal4'));
            $this->setLocation($fixture->getReference('_reference_ProviderLocation1'));
            $this->setTimezone($fixture->getReference('_reference_ProviderTimezone145'));
            $this->setUseDefaultLocation(false);
        })->call($item3);

        $this->addReference('_reference_ProviderUser3', $item3);
        $this->sanitizeEntityValues($item3);
        $manager->persist($item3);

        $item4 = $this->createEntityInstance(User::class);
        (function () use ($fixture, $password) {
            $this->setName("Dana");
            $this->setLastname("Disabled");
            $this->setEmail("dana@democompany.com");
            $this->setPass($password);
            $this->setDoNotDisturb(false);
            $this->setIsBoss(false);
            $this->setMaxCalls(1);
            $this->setGsQRCode(false);
            $this->setCompany($fixture->getReference('_reference_ProviderCompany1'));
            $this->setTransformationRuleSet($fixture->getReference('_reference_ProviderTransformationRuleSet70'));
            $this->setTimezone($fixture->getReference('_reference_ProviderTimezone145'));
            $this->setUseDefaultLocation(false);
        })->call($item4);

        $this->addReference('_reference_ProviderUser4', $item4);
        $this->sanitizeEntityValues($item4);
        (function () {
            $this->setActive(false);
        })->call($item4);
        $manager->persist($item4);

        $manager->flush();
    }

    public function getDependencies()
    {
        return array(
            ProviderTransformationRuleSet::class,
            ProviderLocation::class,
            ProviderTerminal::class,
            ProviderDdi::class,
            ProviderTimezone::class,
            ProviderCompany::class
        );
    }
}
