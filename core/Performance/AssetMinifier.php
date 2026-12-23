<?php
declare(strict_types=1);
namespace AAF\Performance;
use RuntimeException;
final class AssetMinifier {
    public function __construct(private readonly string $buildDirectory){if(!is_dir($buildDirectory)){mkdir($buildDirectory,0700,true);} }
    public function compile(string $source,string $type): array{
        if(!is_file($source)){throw new RuntimeException('Asset source not found');}
        $content=(string)file_get_contents($source);
        if ($type === 'js') {
            $min = preg_replace('/\/\*.*?\*\//s', '', $content) ?? $content;
            $min = preg_replace('/\s*([{};,])\s*/', '$1', $min) ?? $min;
            $min = preg_replace('/\s+/', ' ', $min) ?? $min;
        } elseif ($type === 'css') {
            $min = preg_replace('/\/\*.*?\*\//s', '', $content) ?? $content;
            $min = preg_replace('/\s*([{};,])\s*/', '$1', $min) ?? $min;
            $min = preg_replace('/\s+/', ' ', $min) ?? $min;
        } else {
            $min = preg_replace('/<!--.*?-->/s', '', $content) ?? $content;
            $min = preg_replace('/\s+/', ' ', $min) ?? $min;
        }
        $hash=hash('sha256',$min);
        $ext=$type==='js'?'js':($type==='css'?'css':'html');
        $file=rtrim($this->buildDirectory,'/').'/'.substr($hash,0,16).'.'.$ext;
        file_put_contents($file,$min);
        return ['file'=>$file,'hash'=>$hash,'url'=>basename($file)];
    }
}
