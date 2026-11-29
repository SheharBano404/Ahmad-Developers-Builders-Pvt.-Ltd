<?php

declare(strict_types=1);

function run(array $command, string $directory): void
{
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $directory);
    if (! is_resource($process) || proc_close($process) !== 0) {
        throw new RuntimeException('Command failed: '.implode(' ', $command));
    }
}

function composerCommand(): array
{
    return PHP_OS_FAMILY === 'Windows' ? ['cmd.exe', '/d', '/c', 'composer.bat'] : ['composer'];
}

function copyFile(string $source, string $destination): void
{
    $parent = dirname($destination);
    if (! is_dir($parent) && ! mkdir($parent, 0775, true) && ! is_dir($parent)) {
        throw new RuntimeException('Could not create '.$parent);
    }

    if (! copy($source, $destination)) {
        throw new RuntimeException('Could not copy '.$source);
    }
}

function copyTree(string $source, string $destination): void
{
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($items as $item) {
        $relative = substr($item->getPathname(), strlen($source) + 1);
        $extension = strtolower($item->getExtension());
        if ($item->isFile() && ! $item->isLink() && ! str_starts_with($item->getFilename(), '.env')
            && ! in_array($extension, ['sqlite', 'sqlite3', 'sql', 'log'], true)) {
            copyFile($item->getPathname(), $destination.'/'.$relative);
        }
    }
}

try {
    $root = dirname(__DIR__);
    $backend = $root.'/backend';
    if (! class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension before building.');
    }

    $composer = composerCommand();
    if (isset($argv[1])) {
        $phar = realpath($argv[1]);
        if ($phar === false || ! is_file($phar)) {
            throw new RuntimeException('Composer PHAR file not found.');
        }
        $composer = [PHP_BINARY, $phar];
    }

    $release = 'adb-release-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    $output = $root.'/release';
    $stage = $output.'/'.$release;
    if (! mkdir($stage, 0775, true)) {
        throw new RuntimeException('Could not create release staging directory.');
    }

    run(['node', 'node_modules/vite/bin/vite.js', 'build'], $root);
    foreach (['app', 'config', 'database/migrations', 'database/seeders', 'resources/views', 'routes'] as $directory) {
        copyTree($backend.'/'.$directory, $stage.'/'.$directory);
    }
    foreach ([
        'artisan', 'composer.json', 'composer.lock', 'bootstrap/app.php', 'bootstrap/providers.php',
        'bootstrap/cache/.gitignore', 'public/.htaccess', 'public/index.php', 'public/robots.txt',
        'public/uploads/.htaccess', 'storage/app/private/.gitignore', 'storage/app/public/.gitignore',
        'storage/framework/cache/data/.gitignore', 'storage/framework/cache/locks/.gitignore',
        'storage/framework/sessions/.gitignore', 'storage/framework/views/.gitignore',
        'storage/logs/.gitignore',
    ] as $file) {
        copyFile($backend.'/'.$file, $stage.'/'.$file);
    }
    copyFile($backend.'/.env.production.example', $stage.'/.env.example');
    copyFile($root.'/DEPLOY.md', $stage.'/DEPLOY.md');

    run(['node', 'scripts/install-frontend.mjs', $stage], $root);
    run([...$composer, 'install', '--no-dev', '--optimize-autoloader', '--prefer-dist', '--no-interaction'], $stage);

    $archive = $stage.'.zip';
    $zip = new ZipArchive;
    if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
        throw new RuntimeException('Could not open release ZIP.');
    }

    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS));
    foreach ($items as $item) {
        $path = $item->getPathname();
        $relative = str_replace('\\', '/', substr($path, strlen($stage) + 1));
        if (! $item->isFile() || $item->isLink()) {
            continue;
        }
        if (! $zip->addFile($path, $relative)) {
            throw new RuntimeException('Could not archive '.$relative);
        }
        if (in_array($item->getExtension(), ['mp4', 'webm'], true)) {
            $zip->setCompressionName($relative, ZipArchive::CM_STORE);
        }
    }
    if (! $zip->close()) {
        throw new RuntimeException('Could not finish release ZIP.');
    }
    echo "Release created: {$archive}\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
