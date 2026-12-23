<?php
declare(strict_types=1);
require_once __DIR__ . '/layout.php';
$content = <<<'HTML'
<div class="breadcrumb"><a href="/tools">Tools</a><span aria-hidden="true">/</span><span>Meta Tag Generator</span></div>
<section class="tool-layout"><div>
  <header class="page-heading"><p class="eyebrow">SEO Tool</p><h1>Meta Tag Generator</h1><p>Create a search-friendly title and description.</p></header>
  <form id="tool-form" class="tool-form" action="/tools/execute" method="post" data-aaf-tool-form>
    <label for="page-title">Page title</label><input id="page-title" name="title" maxlength="70" required>
    <label for="page-description">Page description</label><textarea id="page-description" name="description" maxlength="160" required></textarea>
    <input type="hidden" name="tool" value="{{TOOL_SLUG}}">
    <button type="submit">Generate</button>
  </form>
  <section class="result-panel" aria-live="polite" data-aaf-tool-result><div class="result-heading"><h2>Result</h2><div><button type="button" data-result-action="copy">Copy</button><button type="button" data-result-action="download">Download</button></div></div><pre id="tool-result">Your generated result will appear here.</pre></section>
</div><aside class="tool-aside"><h2>Related tools</h2><a href="/tools/word-counter">Word Counter</a><a href="/tools/json-formatter">JSON Formatter</a></aside></section>
<article class="seo-article"><h2>How to write effective meta tags</h2><p>Meta tags communicate page intent to search engines and people scanning results. Use a concise, accurate title, include a natural primary phrase, and describe the page's value without exaggeration.</p><h2>Keep titles and descriptions distinct</h2><p>Each page should have a unique title and description that match its content. Avoid keyword stuffing and make every sentence useful for a real reader.</p></article>
<script>
document.getElementById('tool-form').addEventListener('submit',async e=>{e.preventDefault();const form=e.currentTarget,result=document.getElementById('tool-result');result.textContent='Generating…';try{const r=await fetch(form.action,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:new FormData(form)});const data=await r.json();result.textContent=typeof data.result==='string'?data.result:JSON.stringify(data,null,2);}catch(error){result.textContent='Unable to generate a result. Please try again.';}});
document.querySelector('[data-result-action="copy"]').addEventListener('click',async()=>navigator.clipboard?.writeText(document.getElementById('tool-result').textContent));
document.querySelector('[data-result-action="download"]').addEventListener('click',()=>{const blob=new Blob([document.getElementById('tool-result').textContent],{type:'text/plain'}),a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='aaf-result.txt';a.click();URL.revokeObjectURL(a.href);});
</script>
HTML;
$content = str_replace('{{TOOL_SLUG}}', $toolSlug ?? 'meta-tag-generator', $content);
echo aaf_pro_grid_layout($title ?? 'Meta Tag Generator', $content, 'Generate page titles and descriptions for better on-page SEO.');
