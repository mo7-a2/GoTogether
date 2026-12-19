<?php
/** GoTogether — admin and operations screens, ratings, alternatives. */
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Backoffice;

class ManageController extends Controller
{
    private function show(string $view, string $section, array $data): void
    {
        $this->view('manage/' . $view, $data + ['title' => 'GoTogether', 'section' => $section], 'dashboard');
    }

    private function done(string $path, string $message, string $type = 'success'): void
    {
        Session::flash($type, $message);
        $this->redirect($path);
    }

    public function users(Request $r): void
    {
        $this->show('users', 'users', ['users' => (new Backoffice())->users(), 'me' => (int)Session::get('user_id')]);
    }

    public function updateUser(Request $r, int $id): void
    {
        $role = (string)$r->input('role', 'passenger');
        $status = (string)$r->input('status');
        if ($id === (int)Session::get('user_id') || !in_array($role, ['passenger', 'operations', 'admin'], true)
            || !in_array($status, ['active', 'suspended'], true)) {
            $this->done('/admin/users', 'That change is not allowed.', 'error');
            return;
        }
        (new Backoffice())->updateUser($id, $role, $status);
        $this->done('/admin/users', 'User updated.');
    }

    public function fare(Request $r): void
    {
        $this->show('fare', 'fare', ['fare' => (new Backoffice())->fare()]);
    }

    public function saveFare(Request $r): void
    {
        $values = [];
        foreach (Backoffice::FARE as $field) {
            $value = $r->input($field);
            if (!is_numeric($value) || $value < 0 || $value > 1000) {
                $this->done('/admin/fare-settings', 'Every price must be a number from 0 to 1000.', 'error');
                return;
            }
            $values[$field] = (float)$value;
        }
        (new Backoffice())->saveFare($values, (int)Session::get('user_id'));
        $this->done('/admin/fare-settings', 'New prices saved.');
    }

    public function rides(Request $r): void
    {
        $this->show('rides', 'rides', ['rides' => (new Backoffice())->rides()]);
    }

    public function complaints(Request $r): void
    {
        $this->show('complaints', 'complaints', ['items' => (new Backoffice())->complaints()]);
    }

    public function review(Request $r, int $id): void
    {
        $status = (string)$r->input('status');
        if (!in_array($status, ['open', 'under_review', 'resolved', 'rejected', 'closed'], true)) {
            $this->done('/operations/complaints', 'Unknown status.', 'error');
            return;
        }
        (new Backoffice())->review($id, $status, substr(trim((string)$r->input('note')), 0, 500), (int)Session::get('user_id'));
        $this->done('/operations/complaints', 'Complaint updated.');
    }

    public function ratings(Request $r): void
    {
        $this->show('ratings', 'ratings', ['rides' => (new Backoffice())->toRate((int)Session::get('user_id'))]);
    }

    public function rate(Request $r, int $id): void
    {
        $stars = (int)$r->input('stars');
        try {
            if ($stars < 1 || $stars > 5) {
                throw new \DomainException('Choose 1 to 5 stars.');
            }
            (new Backoffice())->rate($id, (int)Session::get('user_id'), $stars, substr(trim((string)$r->input('comment')), 0, 500));
            $this->done('/ratings', 'Thank you for your rating.');
        } catch (\DomainException $e) {
            $this->done('/ratings', $e->getMessage(), 'error');
        }
    }

    public function alternatives(Request $r): void
    {
        $q = substr(trim((string)$r->input('q', '')), 0, 60);
        $this->show('alternatives', 'alternatives', ['q' => $q, 'items' => (new Backoffice())->alternatives($q)]);
    }
}
