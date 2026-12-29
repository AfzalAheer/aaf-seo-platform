<?php

declare(strict_types=1);

namespace App\Services;

/** Strict allowlist sanitizer for administrator-authored tool articles. */
final class ToolContentSanitizer
{
    private const TAGS = ['h2','h3','h4','p','ul','ol','li','a','img','figure','figcaption','table','thead','tbody','tr','th','td','blockquote','strong','em','u','s','code','pre','details','summary'];

    public static function sanitize(string $html): string
    {
        if (strlen($html) > 100000) {
            throw new \InvalidArgumentException('Tool article content is too large.');
        }
        $html = self::addHeadingIds($html);
        if (class_exists(\HTMLPurifier::class) && class_exists(\HTMLPurifier_Config::class)) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Core.Encoding', 'UTF-8');
            // HTML Purifier disables id attributes by default; enable them for generated H2-H4 TOC anchors.
            $config->set('Attr.EnableID', true);
            $cachePath = self::purifierCachePath();
            if ($cachePath !== null) {
                $config->set('Cache.SerializerPath', $cachePath);
            } else {
                // Avoid cache-directory warnings on read-only/shared hosting.
                $config->set('Cache.DefinitionImpl', null);
            }
            $config->set('HTML.Allowed', 'h2[id|class],h3[id|class],h4[id|class],p[class],ul,ol,li,a[href|title|target|rel],img[src|alt|width|height|class],figure[class],figcaption,table[class],thead,tbody,tr,th[class],td[class],blockquote,strong,em,u,s,code,pre,details,summary');
            $config->set('URI.AllowedSchemes', ['http'=>true,'https'=>true,'mailto'=>true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            // HTML Purifier disables rel tokens by default; explicitly permit the
            // safe relationship values exposed by SunEditor's link dialog.
            $config->set('Attr.AllowedRel', [
                'nofollow' => true,
                'sponsored' => true,
                'noopener' => true,
                'noreferrer' => true,
            ]);
            $config->set('AutoFormat.RemoveEmpty', true);
            // HTMLPurifier finalizes config when the custom HTML definition is requested,
            // so register the editor's semantic subset only after all directives are configured.
            $definition = $config->getHTMLDefinition(true);
            $definition->addElement('figure', 'Block', 'Flow', 'Common');
            $definition->addElement('figcaption', 'Block', 'Inline', 'Common');
            $definition->addElement('details', 'Block', 'Flow', 'Common');
            $definition->addElement('summary', 'Block', 'Inline', 'Common');
            $clean = (new \HTMLPurifier($config))->purify($html);
            return self::normalize($clean);
        }
        return self::domFallback($html);
    }

    private static function purifierCachePath(): ?string
    {
        $root = dirname(__DIR__, 2);
        $storage = $root . DIRECTORY_SEPARATOR . 'storage';
        $cache = $storage . DIRECTORY_SEPARATOR . 'cache';
        $directory = $cache . DIRECTORY_SEPARATOR . 'htmlpurifier';

        foreach ([$storage, $cache, $directory] as $path) {
            if (is_link($path)) {
                return null;
            }
        }
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            return null;
        }
        if (!is_writable($directory)) {
            return null;
        }
        @chmod($directory, 0700);
        return $directory;
    }

    private static function addHeadingIds(string $html): string
    {
        if (!class_exists(\DOMDocument::class)) {
            $used = [];
            return (string) preg_replace_callback('~<(h2|h3|h4)(?:\s[^>]*)?>(.*?)</\1>~is', static function (array $match) use (&$used): string {
                $base = self::slug(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $id = $base;
                $suffix = 2;
                while (isset($used[$id])) $id = $base . '-' . $suffix++;
                $used[$id] = true;
                $tag = strtolower($match[1]);
                return '<' . $tag . ' id="' . $id . '">' . $match[2] . '</' . $tag . '>';
            }, $html);
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $doc->loadHTML('<?xml encoding="UTF-8"><div id="aaf-article-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $loaded ? $doc->getElementById('aaf-article-root') : null;
        if (!$root instanceof \DOMElement) return '';
        $used = [];
        foreach (['h2','h3','h4'] as $tag) {
            foreach ($root->getElementsByTagName($tag) as $heading) {
                $base = self::slug((string)$heading->textContent);
                $id = $base;
                $i = 2;
                while (isset($used[$id])) $id = $base.'-'.$i++;
                $used[$id] = true;
                $heading->setAttribute('id', $id);
            }
        }
        $result = '';
        foreach ($root->childNodes as $child) $result .= $doc->saveHTML($child);
        return $result;
    }

    private static function slug(string $value): string
    {
        if (function_exists('iconv')) $value = (string)(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value) ?: $value);
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/','-',$value),'-'));
        return substr($slug !== '' ? $slug : 'section',0,80);
    }

    private static function normalize(string $html): string
    {
        if (!class_exists(\DOMDocument::class)) return $html;
        $doc = new \DOMDocument('1.0','UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $doc->loadHTML('<?xml encoding="UTF-8"><div id="aaf-normalize-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $loaded ? $doc->getElementById('aaf-normalize-root') : null;
        if (!$root instanceof \DOMElement) return '';
        $remove = [];
        foreach ($root->getElementsByTagName('img') as $image) {
            if (trim($image->getAttribute('alt')) === '' || !self::safeImageUrl($image->getAttribute('src'))) $remove[] = $image;
        }
        foreach ($remove as $image) $image->parentNode?->removeChild($image);
        foreach ($root->getElementsByTagName('a') as $link) {
            if (!self::safeUrl($link->getAttribute('href'))) {
                $link->removeAttribute('href');
                $link->removeAttribute('target');
                $link->removeAttribute('rel');
                continue;
            }
            $relTokens = preg_split('/\\s+/', strtolower(trim($link->getAttribute('rel')))) ?: [];
            $relTokens = array_values(array_intersect(['nofollow', 'sponsored'], $relTokens));
            if ($link->getAttribute('target') === '_blank') {
                $relTokens[] = 'noopener';
                $relTokens[] = 'noreferrer';
            }
            $relTokens = array_values(array_unique($relTokens));
            if ($relTokens !== []) {
                $link->setAttribute('rel', implode(' ', $relTokens));
            } else {
                $link->removeAttribute('rel');
            }
        }
        $result = '';
        foreach ($root->childNodes as $child) $result .= $doc->saveHTML($child);
        return $result;
    }

    private static function domFallback(string $html): string
    {
        if (!class_exists(\DOMDocument::class)) return htmlspecialchars(strip_tags($html),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $doc = new \DOMDocument('1.0','UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $doc->loadHTML('<?xml encoding="UTF-8"><div id="aaf-fallback-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $loaded ? $doc->getElementById('aaf-fallback-root') : null;
        if (!$root instanceof \DOMElement) return htmlspecialchars(strip_tags($html),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $walk = static function(\DOMNode $parent) use (&$walk): void {
            for ($node=$parent->firstChild;$node!==null;) {
                $next=$node->nextSibling;
                if ($node instanceof \DOMElement) {
                    $tag=strtolower($node->tagName);
                    if (!in_array($tag,self::TAGS,true)) {
                        while($node->firstChild)$parent->insertBefore($node->firstChild,$node);
                        $parent->removeChild($node);
                        $node=$next;
                        continue;
                    }
                    $attrs=[];
                    foreach(['href','title','target','rel','src','alt','width','height','class','id'] as $name) if($node->hasAttribute($name))$attrs[$name]=$node->getAttribute($name);
                    while($node->attributes->length)$node->removeAttributeNode($node->attributes->item(0));
                    if($tag==='img' && (!isset($attrs['src'],$attrs['alt']) || trim($attrs['alt'])==='' || !self::safeImageUrl($attrs['src']))) {
                        $parent->removeChild($node);
                        $node=$next;
                        continue;
                    }
                    if($tag==='a' && isset($attrs['href']) && self::safeUrl($attrs['href'])) {
                        $node->setAttribute('href',$attrs['href']);
                        if(($attrs['target']??'')==='_blank')$node->setAttribute('target','_blank');
                        $relTokens = preg_split('/\\s+/', strtolower(trim((string) ($attrs['rel'] ?? '')))) ?: [];
                        $relTokens = array_values(array_intersect(['nofollow', 'sponsored'], $relTokens));
                        if (($attrs['target'] ?? '') === '_blank') {
                            $relTokens[] = 'noopener';
                            $relTokens[] = 'noreferrer';
                        }
                        $relTokens = array_values(array_unique($relTokens));
                        if ($relTokens !== []) $node->setAttribute('rel', implode(' ', $relTokens));
                        if(isset($attrs['title']))$node->setAttribute('title',substr($attrs['title'],0,180));
                    } elseif($tag==='img' && isset($attrs['src'],$attrs['alt']) && trim($attrs['alt'])!=='' && self::safeImageUrl($attrs['src'])) {
                        $node->setAttribute('src',$attrs['src']);$node->setAttribute('alt',substr(trim($attrs['alt']),0,250));
                        foreach(['width','height'] as $dim)if(isset($attrs[$dim])&&ctype_digit($attrs[$dim]))$node->setAttribute($dim,(string)min(6000,(int)$attrs[$dim]));
                    } elseif(in_array($tag,['h2','h3','h4'],true) && isset($attrs['id']) && preg_match('/^[a-z0-9][a-z0-9-]{0,99}$/',$attrs['id']))$node->setAttribute('id',$attrs['id']);
                    if(isset($attrs['class'])&&preg_match('/^(?:text-align-(?:left|center|right)|responsive-table|tool-image)$/',$attrs['class']))$node->setAttribute('class',$attrs['class']);
                    $walk($node);
                }
                $node=$next;
            }
        };
        $walk($root);
        $result='';foreach($root->childNodes as $child)$result.=$doc->saveHTML($child);
        return $result;
    }

    private static function safeImageUrl(string $url): bool
    {
        if (!self::safeUrl($url)) return false;
        $scheme = parse_url(trim($url), PHP_URL_SCHEME);
        return $scheme === null || in_array(strtolower((string)$scheme), ['http','https'], true);
    }

    private static function safeUrl(string $url): bool
    {
        $url=trim($url);
        if($url===''||preg_match('/[\x00-\x20\x7f\\\\]/',$url)||str_starts_with($url,'//'))return false;
        $scheme=parse_url($url,PHP_URL_SCHEME);
        return $scheme===null?(str_starts_with($url,'/')||str_starts_with($url,'#')):in_array(strtolower((string)$scheme),['http','https','mailto'],true);
    }
}
