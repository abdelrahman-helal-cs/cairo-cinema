<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DB;

/**
 * Ticket e-mails and booking notifications.
 *
 * The sandbox installation writes every message to storage/mail/notifications.log so the
 * flow is visible without an SMTP server. Set mail.driver to "mail" to use PHP's mail().
 */
final class NotificationService
{
    public function notify(?int $userId, ?int $bookingId, string $subject, string $body, string $channel = 'email'): void
    {
        DB::insert(
            'INSERT INTO notification (user_id, booking_id, channel, subject, body, sent_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$userId, $bookingId, $channel, $subject, $body]
        );

        if ((string) Config::get('mail.driver', 'log') === 'mail' && $userId !== null) {
            $email = DB::value('SELECT email FROM user WHERE user_id = ?', [$userId]);
            if (is_string($email) && $email !== '') {
                @mail($email, $subject, $body, 'From: ' . (string) Config::get('mail.from', 'no-reply@cinema.local'));
                return;
            }
        }

        $line = str_repeat('=', 70) . "\n"
            . date('Y-m-d H:i:s') . ' | user: ' . ($userId !== null ? $userId : '-') . ' | booking: ' . ($bookingId !== null ? $bookingId : '-') . "\n"
            . 'Subject: ' . $subject . "\n\n" . $body . "\n";
        @file_put_contents(APP_ROOT . '/storage/mail/notifications.log', $line, FILE_APPEND);
    }

    public function sendTickets(int $bookingId): void
    {
        $booking = DB::one(
            "SELECT b.*, m.title, s.start_time, h.name AS hall_name, br.name AS branch_name,
                    u.email, u.name AS customer_name
               FROM booking b
               JOIN showtime s ON s.showtime_id = b.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
               LEFT JOIN user u ON u.user_id = b.customer_id
              WHERE b.booking_id = ?",
            [$bookingId]
        );
        if ($booking === null) {
            return;
        }

        $tickets = (new TicketService())->forBooking($bookingId);
        $lines   = ['Booking reference: ' . $booking['reference'],
            'Movie: ' . $booking['title'],
            'Branch: ' . $booking['branch_name'] . ' / ' . $booking['hall_name'],
            'Starts: ' . dt((string) $booking['start_time']),
            'Total: ' . money((float) $booking['total_amount']),
            '',
            'Tickets:'];

        foreach ($tickets as $ticket) {
            $lines[] = '  Seat ' . $ticket['row_label'] . $ticket['seat_number'] . ' (' . $ticket['type'] . ')'
                . '  code: ' . $ticket['qr_token'];
        }
        $lines[] = '';
        $lines[] = 'Show this code at the entrance. Each ticket is valid for one entry only.';

        $this->notify(
            $booking['customer_id'] !== null ? (int) $booking['customer_id'] : null,
            $bookingId,
            'Your tickets for ' . $booking['title'] . ' (' . $booking['reference'] . ')',
            implode("\n", $lines)
        );
    }
}
