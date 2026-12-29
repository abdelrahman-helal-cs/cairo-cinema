<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\View;
use App\Services\TicketService;

final class TicketController extends Controller
{
    /**
     * @param array<string,string|null> $params
     */
    public function show(array $params): void
    {
        $token  = (string) ($params['token'] ?? '');
        $service = new TicketService();
        $ticket  = $service->findByToken($token);

        if ($ticket === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Ticket not found']);
            return;
        }

        $this->view('ticket', [
            'title'  => 'Ticket ' . $ticket['reference'],
            'ticket' => $ticket,
        ]);
    }

    public function scanner(): void
    {
        Auth::requireRole(['Admin', 'Employee']);
        $this->view('staff/scan', [
            'title'  => 'Verify a ticket',
            'result' => null,
            'token'  => '',
        ]);
    }

    public function verify(): void
    {
        $this->requirePost();
        Auth::requireRole(['Admin', 'Employee']);

        $token   = (string) $this->input('token', '');
        $service = new TicketService();
        $result  = $service->verify($token, Auth::isAdmin() ? null : Auth::branchId());

        $this->view('staff/scan', [
            'title'  => 'Verify a ticket',
            'result' => $result,
            'token'  => $token,
        ]);
    }
}
