<?php

$finder = PhpCsFixer\Finder::create()
    ->in([__DIR__ . '/app', __DIR__ . '/tests']);

return (new PhpCsFixer\Config())
    ->setRules([
        'no_extra_blank_lines' => [
            'tokens' => ['extra', 'use'],
        ],
        'ordered_class_elements' => [
            'order' => [
                'use_trait',
                'constant',
                'property',
                'construct',
                'destruct',
                'magic',
                'phpunit',
                'method',
            ],
        ],
        'single_line_after_imports' => true,
    ])
    ->setFinder($finder)
    ->setLineEnding(PHP_EOL);
