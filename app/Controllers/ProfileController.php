<?php
/** GoTogether — my profile and photo upload (any signed-in user). */
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;

class ProfileController extends Controller
{
    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    public function show(Request $r): void
    {
        $id = (int)Session::get('user_id');
        $files = glob(app_path("public/uploads/avatars/$id.{jpg,png,webp}"), GLOB_BRACE) ?: [];
        $this->view('profile', [
            'title' => 'My profile — GoTogether', 'section' => 'profile',
            'photo' => $files ? 'uploads/avatars/' . basename($files[0]) . '?v=' . filemtime($files[0]) : null,
        ], 'dashboard');
    }

    public function upload(Request $r): void
    {
        $id = (int)Session::get('user_id');
        $file = $_FILES['photo'] ?? null;
        $ok = $file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024
            && is_uploaded_file($file['tmp_name']);
        // Check the real content, never the name or type sent by the browser.
        $info = $ok ? @getimagesize($file['tmp_name']) : false;
        $ext = $info ? (self::TYPES[$info[2]] ?? null) : null;

        if (!$ext) {
            Session::flash('error', 'Choose a JPG, PNG or WEBP image up to 2 MB.');
        } else {
            $dir = app_path('public/uploads/avatars');
            array_map('unlink', glob("$dir/$id.{jpg,png,webp}", GLOB_BRACE) ?: []);
            $saved = move_uploaded_file($file['tmp_name'], "$dir/$id.$ext");
            Session::flash($saved ? 'success' : 'error', $saved ? 'Photo uploaded.' : 'Could not save the photo.');
        }
        $this->redirect('/profile');
    }
}
