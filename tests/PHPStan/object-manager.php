<?php

declare(strict_types=1);

use App\Shop\Domain\Entity\CustomerInterface;
use App\Shop\Infrastructure\Orm\Entity\Customer;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;

$listener = new ResolveTargetEntityListener();
$listener->addResolveTargetEntity(CustomerInterface::class, Customer::class, []);

$eventManager = new EventManager();
$eventManager->addEventListener(Events::loadClassMetadata, $listener);

$configuration = ORMSetup::createAttributeMetadataConfig([__DIR__ . '/Fixture'], true);
$configuration->enableNativeLazyObjects(true);

return new EntityManager(
    DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]),
    $configuration,
    $eventManager,
);
