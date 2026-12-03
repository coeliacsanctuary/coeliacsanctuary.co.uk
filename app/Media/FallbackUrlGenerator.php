<?php

declare(strict_types=1);

namespace App\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\UnableToCheckFileExistence;
use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

class FallbackUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        $path = $this->getPathRelativeToRoot();

        try {
            if ( ! $this->getDisk()->exists($path)) {
                $this->loadFromFallback($path);
            }
        } catch (UnableToCheckFileExistence) {
            $this->loadFromFallback($path);
        }

        return parent::getUrl();
    }

    protected function getFallbackDisk(): Filesystem
    {
        $config = config("filesystems.disks.{$this->getDiskName()}");

        $bucket = config('media-library.fallback_prefix') . '-' . Str::after($config['bucket'], '-');

        return Storage::build([...$config, 'bucket' => $bucket]);
    }

    protected function loadFromFallback(string $path): void
    {
        $stream = $this->getFallbackDisk()->readStream($path);

        if ($stream) {
            $this->getDisk()->writeStream($path, $stream);
        }
    }
}
