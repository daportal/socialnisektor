<?php

namespace App\Models;

use Aws\S3\Exception\S3Exception;
use Aws\S3\S3Client;
use Latte\Engine;
use Latte\MacroNode;
use Latte\Macros\MacroSet;
use Latte\PhpWriter;
use Nette\SmartObject;
use Tracy\Debugger;

final class Cdn
{
    use SmartObject;

    /** @var string */
    private string $bucket;

    /** @var string */
    private string $endpoint;

    /** @var string */
    private string $key;

    /** @var string */
    private string $secret;

    /** @var string */
    private string $region;

    /** @var string */
    private string $cdn_bucket;

    public function __construct()
    {
        $this->bucket = 'pravnipozice-cz';
        $this->endpoint = 'https://ams3.digitaloceanspaces.com';
        $this->key = 'EWOEGTTZ36OFGHWVF4I3';
        $this->secret = '35qj7LlDAH8ZZ76QEE4vg4wKtRaK3ynGMNbNqH9sEMQ';
        $this->region = 'ams3';
        $this->cdn_bucket = 'ventuco-europe';
    }

    public function upload(string $key, string $file, string $contentType = '') : void
    {
        try {
            $s3 = new S3Client([
                'version' => 'latest',
                'region' => $this->region,
                'endpoint' => $this->endpoint,
                'credentials' => [
                    'key' => $this->key,
                    'secret' => $this->secret,
                ],
            ]);

            $params = [
                'Bucket' => $this->cdn_bucket,
                'Key' => $this->bucket . '/' . $key,
                'ACL' => 'public-read',
                'Body' => $file
            ];

            if ($contentType != '') {
                $params['ContentType'] = $contentType;
            }

            $insert = $s3->putObject($params);
        } catch (S3Exception $ex) {
            Debugger::log($ex->getMessage());
        }
    }

    public function getAsset(string $path) : string
    {
        return "https://{$this->cdn_bucket}.{$this->region}.digitaloceanspaces.com/{$this->bucket}/{$path}";
    }

    public function injectMacros(Engine &$latte) : void
    {
        $macroSet = new MacroSet($latte->getCompiler());

        $cdn_bucket = $this->cdn_bucket;
        $region = $this->region;
        $bucket = $this->bucket;

        $macroSet->addMacro(
            'asset',
            function (MacroNode $node, PhpWriter $writer) use ($cdn_bucket, $bucket, $region) {
                return $writer->write('$args = %node.array; echo "https://'.$cdn_bucket.'.'.$region.'.cdn.digitaloceanspaces.com/'.$bucket.'/$args[0]";');
            },
            ''
        );
    }

}