<?php
/** GoTogether — my complaints: create, read, update, delete (passenger and driver). */
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Complaint;

class ComplaintController extends Controller
{
    public const CATEGORIES = ['Driver', 'Payment', 'App', 'Other'];

    private function user(): int
    {
        return (int)Session::get('user_id');
    }

    public function index(Request $r, int $id = 0): void
    {
        $model = new Complaint();
        $this->view('complaints', [
            'title' => 'My complaints — GoTogether', 'section' => 'complaints',
            'items' => $model->mine($this->user()),
            'edit' => $id ? $model->editable($id, $this->user()) : null,
        ], 'dashboard');
    }

    public function store(Request $r, int $id = 0): void
    {
        $category = (string)$r->input('category');
        $subject = trim((string)$r->input('subject'));
        $text = trim((string)$r->input('description'));
        if (!in_array($category, self::CATEGORIES, true) || strlen($subject) < 3 || strlen($subject) > 150
            || strlen($text) < 10 || strlen($text) > 2000) {
            Session::flash('error', 'Write a subject (3 characters or more) and details (10 characters or more).');
            $this->redirect($id ? "/complaints/$id/edit" : '/complaints');
            return;
        }
        (new Complaint())->save($id ?: null, $this->user(), $category, $subject, $text);
        Session::flash('success', 'Complaint saved.');
        $this->redirect('/complaints');
    }

    public function delete(Request $r, int $id): void
    {
        (new Complaint())->archive($id, $this->user());
        Session::flash('success', 'Complaint deleted.');
        $this->redirect('/complaints');
    }
}
