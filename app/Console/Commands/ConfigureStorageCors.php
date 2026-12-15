<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('honk:storage-cors')]
#[Description('Lets browsers upload to and download from the file bucket straight from this app\'s address')]
final class ConfigureStorageCors extends Command
{
    public function handle(): int
    {
        Attachment::client()->putBucketCors([
            'Bucket' => config()->string('filesystems.disks.s3.bucket'),
            'CORSConfiguration' => ['CORSRules' => [[
                'AllowedOrigins' => [config()->string('app.url')],
                'AllowedMethods' => ['GET', 'HEAD', 'PUT'],
                'AllowedHeaders' => ['*'],
                'ExposeHeaders' => ['ETag'],
                'MaxAgeSeconds' => 3600,
            ]]],
        ]);

        $this->info('CORS set for '.config()->string('app.url').'.');

        return self::SUCCESS;
    }
}
