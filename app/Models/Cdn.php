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

    public function __construct(
        private string $bucket,
        private string $endpoint,
        private string $key,
        private string $secret,
        private string $region,
        private string $cdn_bucket
    ) {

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
        return "https://cdn.pravnipozice.cz/{$this->bucket}/{$path}";
    }

    public function injectMacros(Engine &$latte) : void
    {
        $macroSet = new MacroSet($latte->getCompiler());

        $bucket = $this->bucket;

        $macroSet->addMacro(
            'asset',
            function (MacroNode $node, PhpWriter $writer) use ($bucket) {
                return $writer->write('$args = %node.array; echo "https://cdn.pravnipozice.cz/'.$bucket.'/$args[0]";');
            },
            ''
        );
    }

}