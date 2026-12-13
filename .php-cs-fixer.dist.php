<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    // Templates sind bewusst ausgenommen: HTML mit eingebettetem PHP.
    ->in([__DIR__ . '/src', __DIR__ . '/config', __DIR__ . '/tests', __DIR__ . '/public'])
    ->append([__DIR__ . '/bin/console', __FILE__]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PER-CS2.0' => true,
        '@PHP83Migration' => true,
        'declare_strict_types' => true,
        'strict_comparison' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'array_syntax' => ['syntax' => 'short'],
        'trailing_comma_in_multiline' => true,
    ])
    ->setFinder($finder);
