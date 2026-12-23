<?php

/**
 * app/Tools/Seo/SerpPreview.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Seo;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * SerpPreview class implementation.
 */
final class SerpPreview extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('serp-preview', 'SERP Preview');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'SERP title', 'type' => 'text'],
            ['name' => 'description', 'label' => 'SERP description', 'type' => 'textarea'],
            ['name' => 'url', 'label' => 'Result URL', 'type' => 'url']
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        $title=trim((string)($input['title']??''));$description=trim((string)($input['description']??''));$url=trim((string)($input['url']??''));$errors=[];if($title==='')$errors[]='SERP title is required.';if($description==='')$errors[]='SERP description is required.';if(filter_var($url,FILTER_VALIDATE_URL)===false)$errors[]='A valid absolute result URL is required.';if($errors)return new ToolResult(false,[],[$errors[0]]);
        $warnings=[];if(strlen($title)>60)$warnings[]='Title may be truncated in search results.';if(strlen($description)>160)$warnings[]='Description may be truncated in search results.';
        $inspection=SeoHttpSupport::inspect($url);if(($inspection['status']??0)>=400)$warnings[]='Target URL returned HTTP '.$inspection['status'].'.';
        return new ToolResult(true,['preview'=>['title'=>$title,'description'=>$description,'url'=>$url],'http'=>$inspection,'table'=>[['Title characters',strlen($title)],['Description characters',strlen($description)],['URL host',parse_url($url,PHP_URL_HOST)],['HTTP status',$inspection['status']??0]],'warnings'=>$warnings,'snippet'=>"$title\n$description\n$url"],[]);
    }
}
