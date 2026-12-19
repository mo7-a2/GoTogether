<?php
/** GoTogether — passenger rides: CRUD pages and two AJAX endpoints. */
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Booking;

class RideController extends Controller
{
    private function user(): int
    {
        return (int)Session::get('user_id');
    }

    private function page(string $view, string $section, array $data): void
    {
        $this->view('passenger/' . $view, $data + ['title' => 'GoTogether — rides', 'section' => $section], 'dashboard');
    }

    public function index(Request $r): void
    {
        $this->page('rides', 'rides', ['rides' => (new Booking())->all($this->user())]);
    }

    public function create(Request $r): void
    {
        $m = new Booking();
        $this->page('ride-form', 'book', ['ride' => null, 'landmarks' => $m->landmarks(), 'methods' => $m->methods()]);
    }

    public function show(Request $r, int $id): void
    {
        $ride = (new Booking())->find($id, $this->user());
        if (!$ride) {
            http_response_code(404);
            View::renderError('404');
            return;
        }
        $this->page('ride-show', 'rides', ['ride' => $ride]);
    }

    public function edit(Request $r, int $id): void
    {
        $m = new Booking();
        $ride = $m->find($id, $this->user());
        if (!$ride || $ride['status'] !== 'pending') {
            Session::flash('error', 'Only a pending ride can be edited.');
            $this->redirect('/passenger/rides');
            return;
        }
        $this->page('ride-form', 'rides', ['ride' => $ride, 'landmarks' => $m->landmarks(), 'methods' => $m->methods()]);
    }

    public function store(Request $r): void
    {
        $this->save($r, null);
    }

    public function update(Request $r, int $id): void
    {
        $this->save($r, $id);
    }

    private function save(Request $r, ?int $id): void
    {
        $m = new Booking();
        $from = (int)$r->input('from');
        $to = (int)$r->input('to');
        $method = (int)$r->input('method');
        $back = $id ? "/passenger/rides/$id/edit" : '/passenger/book';
        $quote = $m->estimate($from, $to);
        if (!$quote || !in_array($method, array_map('intval', array_column($m->methods(), 'method_id')), true)) {
            Session::flash('error', 'Choose two different places and a payment method.');
            $this->redirect($back);
            return;
        }
        try {
            if ($id) {
                $m->update($id, $this->user(), $from, $to, $method, $quote);
            } else {
                $id = $m->create($this->user(), $from, $to, $method, $quote);
            }
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/passenger/rides');
            return;
        }
        Session::flash('success', 'Ride saved.');
        $this->redirect("/passenger/rides/$id");
    }

    public function cancel(Request $r, int $id): void
    {
        try {
            $reason = trim((string)$r->input('reason'));
            if (strlen($reason) < 5) {
                throw new \DomainException('Write a cancellation reason (5 characters or more).');
            }
            (new Booking())->cancel($id, $this->user(), substr($reason, 0, 255));
            Session::flash('success', 'Ride cancelled.');
        } catch (\DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect("/passenger/rides/$id");
    }

    /** AJAX: live fare estimate. */
    public function estimate(Request $r): void
    {
        $quote = (new Booking())->estimate((int)$r->input('from'), (int)$r->input('to'));
        $quote ? Response::ok($quote) : Response::error('Choose two different places.', 422);
    }

    /** AJAX: current status of my own ride. */
    public function status(Request $r, int $id): void
    {
        $ride = (new Booking())->find($id, $this->user());
        $ride ? Response::ok(['status' => $ride['status']]) : Response::error('Ride not found.', 404);
    }
}
