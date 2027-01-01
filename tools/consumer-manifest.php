<?php

$manifest = [
    'name' => 'wpkg/consumer-smoke',
    'repositories' => [[
        'type' => 'path',
        'url' => dirname(__DIR__),
        'options' => ['symlink' => false, 'versions' => ['wpkg/wpkg-php' => 'dev-local']],
    ]],
    'require' => ['wpkg/wpkg-php' => 'dev-local'],
];

$path = $argv[1] ?? throw new InvalidArgumentException('Pass the consumer composer.json path.');
if (file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n") === false) {
    throw new RuntimeException("Could not write $path");
}
