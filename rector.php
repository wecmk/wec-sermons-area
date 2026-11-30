<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Symfony\Set\SymfonySetList;
use Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeDeclarationBasedOnParentClassMethodRector;

$containerXml = __DIR__ . '/var/cache/dev/App_KernelDevDebugContainer.xml';
if (!file_exists($containerXml)) {
    $containerXml = __DIR__ . '/var/cache/test/App_KernelTestDebugContainer.xml';
}

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withSymfonyContainerXml($containerXml)
    ->withPhpSets(php84: true)
    ->withComposerBased(
        twig: true,
        doctrine: true,
        phpunit: true,
        symfony: true,
    )
    ->withPreparedSets(
        codeQuality: true,
        doctrineCodeQuality: true,
        symfonyCodeQuality: true,
    )
    ->withAttributesSets(
        symfony: true,
        doctrine: true,
        sensiolabs: true,
    )
    ->withSets([
        SymfonySetList::SYMFONY_CONSTRUCTOR_INJECTION,
    ])
    ->withRules([
        AddReturnTypeDeclarationBasedOnParentClassMethodRector::class,
    ]);
