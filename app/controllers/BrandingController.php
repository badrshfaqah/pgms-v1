<?php
class BrandingController extends Controller
{
    public function logo(): void
    {
        $k = req('k') === 'favicon' ? 'favicon' : 'logo_file';
        $f = setting($k);
        if (!$f) { http_response_code(404); exit; }
        header('Cache-Control: public, max-age=86400');
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'ico' => 'image/x-icon'][$ext] ?? 'application/octet-stream';
        Upload::send($f, 'logo.' . $ext, $mime, true);
    }
}
