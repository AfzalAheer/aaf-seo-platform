<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class AdblockDiagnosticsController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $nonce = htmlspecialchars((string)($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8');
        $content = '<section class="page-header"><div><h1>Ad delivery diagnostics</h1><p>Tests whether this administrator browser hides a local ad-test element. This check runs only on this page.</p></div></section>'
            . '<section class="panel"><div class="panel-body"><p id="adblock-result" role="status" aria-live="polite">Checking this browser…</p>'
            . '<p>This diagnostic does not send a result to the server, create a visitor profile, store identifiers, or track public visitors.</p>'
            . '<p><a href="/admin/ads">Open advertisement placements</a></p></div></section>'
            . '<div class="ad-unit ad-banner adsbox" aria-hidden="true" style="position:absolute;left:-10000px;top:-10000px;width:10px;height:10px">ad</div>'
            . '<script nonce="' . $nonce . '">(function(){var node=document.querySelector(".adsbox");var blocked=!node||node.offsetHeight===0||node.offsetWidth===0||getComputedStyle(node).display==="none"||getComputedStyle(node).visibility==="hidden";var target=document.getElementById("adblock-result");target.textContent=blocked?"A content blocker may be hiding ad elements in this browser.":"The local ad-test element is visible; no blocker was detected by this simple check.";})();</script>';
        return $this->html('Ad Delivery Diagnostics', 'adblock-diagnostics', $content);
    }
}
