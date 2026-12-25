<?php

/**
 * app/Controllers/Admin/AddonsController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Addons\AddonManager;
use AAF\Addons\LicenseClient;
use AAF\Addons\ManifestValidator;
use AAF\Addons\SnapshotRollback;
use AAF\Addons\SignatureVerifier;
use AAF\Http\Request;
use AAF\Http\Response;

/**
 * AddonsController class implementation.
 */
final class AddonsController extends AdminControllerBase
{
    /**
     * Execute the manager operation.
     *
     * @return mixed
     */
    private function manager(): AddonManager
    {
        $root = dirname(__DIR__, 3);
        return new AddonManager(
            $root . '/addons',
            new ManifestValidator(),
            new SnapshotRollback($root . '/storage/addons/snapshots'),
            new SignatureVerifier(),
            \\AAF\\Addons\\TrustedKeyring::fromEnvironment()
        );
    }
    /**
     * Execute the root operation.
     *
     * @return mixed
     */
    private function root(): string { return dirname(__DIR__, 3); }

    /**
     * Execute the index operation.
     *
     * @return mixed
     */
    public function index(Request $request): Response
    {
        $manager = $this->manager();
        $addons = $manager->available();
        $token = $this->security?->csrfToken() ?? '';
        $licenseFile = $this->root() . '/storage/addons/licenses.json';
        $licenses = is_file($licenseFile) ? (json_decode((string) file_get_contents($licenseFile), true) ?: []) : [];
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/addons.php';
        return $this->html('AddonsAF Manager', 'addons', (string) ob_get_clean());
    }
    /**
     * Execute the inspect operation.
     *
     * @return mixed
     */
    public function inspect(Request $request): Response
    {
        $upload = $_FILES['addon'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return (new Response())->status(422)->json(['error'=>'Addon ZIP required']);
        try { return (new Response())->json(['manifest' => $this->manager()->inspectZip((string)$upload['tmp_name'])]); } catch (\Throwable $e) { return (new Response())->status(422)->json(['error'=>$e->getMessage()]); }
    }
    /**
     * Execute the install operation.
     *
     * @return mixed
     */
    public function install(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $upload = $_FILES['addon'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return (new Response())->status(422)->json(['error'=>'Addon ZIP required']);
        try { $this->manager()->install((string)$upload['tmp_name']); $this->audit('install','addon'); } catch (\Throwable $e) { return (new Response())->status(422)->json(['error'=>$e->getMessage()]); }
        return (new Response())->header('Location','/admin/addons')->status(302)->body('');
    }
    /**
     * Execute the rollback operation.
     *
     * @return mixed
     */
    public function rollback(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $slug=(string)$request->input('slug',''); $snapshot=(string)$request->input('snapshot','');
        if(!preg_match('/^[a-z0-9-]+$/',$slug)||$snapshot==='')return (new Response())->status(422)->json(['error'=>'Slug and snapshot required']);
        try {(new SnapshotRollback($this->root().'/storage/addons/snapshots'))->rollback($snapshot,$this->root().'/addons/'.$slug);} catch (\Throwable $e){return (new Response())->status(422)->json(['error'=>$e->getMessage()]);}
        $this->audit('rollback','addon'); return (new Response())->header('Location','/admin/addons')->status(302)->body('');
    }
    /**
     * Execute the activate operation.
     *
     * @return mixed
     */
    public function activate(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $slug=(string)$request->input('slug',''); $active=(int)$request->input('active',0);
        if(!preg_match('/^[a-z0-9-]+$/',$slug))return (new Response())->status(422)->json(['error'=>'Addon not found']);
        try {
            $this->manager()->activate($slug, $active === 1);
        } catch (\Throwable $exception) {
            return (new Response())->status(422)->json(['error'=>$exception->getMessage()]);
        }
        $this->audit($active?'activate':'deactivate','addon');return (new Response())->header('Location','/admin/addons')->status(302)->body('');
    }
    /**
     * Execute the license operation.
     *
     * @return mixed
     */
    public function license(Request $request): Response
    {
        if (!$this->verifyCsrf($this->security, $request->input('_csrf',''))) return $this->forbidden();
        $slug=(string)$request->input('slug','');$key=(string)$request->input('license_key','');$endpoint=(string)$request->input('endpoint','');
        if($slug===''||$key===''||!filter_var($endpoint,FILTER_VALIDATE_URL))return (new Response())->status(422)->json(['error'=>'Slug, license key and valid endpoint required']);
        try{$result=(new LicenseClient($this->root().'/storage/addons/cache'))->activate($slug,$key,$endpoint);$file=$this->root().'/storage/addons/licenses.json';if(!is_dir(dirname($file)))mkdir(dirname($file),0700,true);$licenses=is_file($file)?(json_decode((string)file_get_contents($file),true)?:[]):[];$licenses[$slug]=$result;file_put_contents($file,json_encode($licenses,JSON_PRETTY_PRINT));}catch(\Throwable $e){return (new Response())->status(422)->json(['error'=>$e->getMessage()]);}
        $this->audit('license','addon');return (new Response())->header('Location','/admin/addons')->status(302)->body('');
    }
}
