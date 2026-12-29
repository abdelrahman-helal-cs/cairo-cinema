<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DB;

/**
 * Digital tickets: generation with a signed random QR token, and verification at the entrance
 * (requirements 11 and 12).
 */
final class TicketService
{
    /**
     * One ticket per sold seat. Safe to call twice: existing tickets are kept.
     *
     * @return int number of tickets created
     */
    public function generateForBooking(int $bookingId): int
    {
        $seats = DB::all(
            "SELECT bs.booking_seat_id FROM booking_seat bs
              LEFT JOIN ticket t ON t.booking_seat_id = bs.booking_seat_id
             WHERE bs.booking_id = ? AND bs.status = 'Sold' AND t.ticket_id IS NULL",
            [$bookingId]
        );

        $created = 0;
        foreach ($seats as $seat) {
            $token = bin2hex(random_bytes(20));
            try {
                DB::insert(
                    "INSERT INTO ticket (booking_seat_id, qr_token, status, issued_at) VALUES (?, ?, 'Valid', NOW())",
                    [$seat['booking_seat_id'], $token]
                );
                $created++;
            } catch (\Throwable $e) {
                if (!DB::isDuplicateKey($e)) {
                    throw $e;
                }
            }
        }
        return $created;
    }

    /**
     * Verify a scanned QR token and mark the ticket used.
     *
     * @param int|null $inspectorBranchId null for an administrator
     * @return array{ok:bool,reason:string,ticket:array<string,mixed>|null}
     */
    public function verify(string $token, ?int $inspectorBranchId): array
    {
        $token = trim($token);
        if ($token === '') {
            return ['ok' => false, 'reason' => 'No ticket code was scanned.', 'ticket' => null];
        }

        $ticket = DB::one(
            "SELECT t.ticket_id, t.qr_token, t.status, t.used_at,
                    st.row_label, st.seat_number, st.type,
                    h.name AS hall_name, h.branch_id, br.name AS branch_name,
                    s.start_time, m.title, m.duration, b.reference, b.booking_id
               FROM ticket t
               JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id
               JOIN seat st ON st.seat_id = bs.seat_id
               JOIN booking b ON b.booking_id = bs.booking_id
               JOIN showtime s ON s.showtime_id = bs.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
              WHERE t.qr_token = ?",
            [$token]
        );

        if ($ticket === null) {
            return ['ok' => false, 'reason' => 'Unknown ticket. This code was not issued by the system.', 'ticket' => null];
        }
        if ($ticket['status'] === 'Used') {
            return [
                'ok'     => false,
                'reason' => 'Ticket already used at ' . dt((string) $ticket['used_at']) . '.',
                'ticket' => $ticket,
            ];
        }
        if ($ticket['status'] !== 'Valid') {
            return ['ok' => false, 'reason' => 'Ticket is ' . strtolower((string) $ticket['status']) . '.', 'ticket' => $ticket];
        }
        if ($inspectorBranchId !== null && (int) $inspectorBranchId !== (int) $ticket['branch_id']) {
            return [
                'ok'     => false,
                'reason' => 'Wrong branch: this ticket is for ' . $ticket['branch_name'] . '.',
                'ticket' => $ticket,
            ];
        }

        $before = (int) Config::get('booking.entry_window_minutes_before', 30);
        $after  = (int) Config::get('booking.entry_window_minutes_after', 15);
        $start  = strtotime((string) $ticket['start_time']);
        $end    = $start + ((int) $ticket['duration'] + $after) * 60;

        if (time() < $start - $before * 60) {
            return [
                'ok'     => false,
                'reason' => 'Too early. Entry opens at ' . date('H:i', $start - $before * 60) . '.',
                'ticket' => $ticket,
            ];
        }
        if (time() > $end) {
            return ['ok' => false, 'reason' => 'The show already ended.', 'ticket' => $ticket];
        }

        // Conditional update: only one scanner can flip Valid -> Used.
        $updated = DB::run("UPDATE ticket SET status = 'Used', used_at = NOW() WHERE ticket_id = ? AND status = 'Valid'", [$ticket['ticket_id']]);
        if ($updated !== 1) {
            $fresh = DB::one('SELECT status, used_at FROM ticket WHERE ticket_id = ?', [$ticket['ticket_id']]);
            return [
                'ok'     => false,
                'reason' => 'Ticket was just scanned by another device (' . dt($fresh !== null ? (string) $fresh['used_at'] : null) . ').',
                'ticket' => $ticket,
            ];
        }

        return ['ok' => true, 'reason' => 'Entry accepted.', 'ticket' => $ticket];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function forBooking(int $bookingId): array
    {
        return DB::all(
            "SELECT t.*, st.row_label, st.seat_number, st.type
               FROM ticket t
               JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id
               JOIN seat st ON st.seat_id = bs.seat_id
              WHERE bs.booking_id = ?
              ORDER BY st.row_label, st.seat_number",
            [$bookingId]
        );
    }

    /**
     * Tickets of shows that already ended are no longer valid for entry.
     */
    public function expirePastTickets(): int
    {
        return DB::run(
            "UPDATE ticket t
               JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id
               JOIN showtime s ON s.showtime_id = bs.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
                SET t.status = 'Expired'
              WHERE t.status = 'Valid'
                AND DATE_ADD(s.start_time, INTERVAL m.duration MINUTE) < NOW()"
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public function findByToken(string $token): ?array
    {
        return DB::one(
            "SELECT t.*, st.row_label, st.seat_number, st.type, s.start_time, m.title,
                    h.name AS hall_name, br.name AS branch_name, b.reference, b.booking_id
               FROM ticket t
               JOIN booking_seat bs ON bs.booking_seat_id = t.booking_seat_id
               JOIN seat st ON st.seat_id = bs.seat_id
               JOIN booking b ON b.booking_id = bs.booking_id
               JOIN showtime s ON s.showtime_id = bs.showtime_id
               JOIN movie m ON m.movie_id = s.movie_id
               JOIN hall h ON h.hall_id = s.hall_id
               JOIN branch br ON br.branch_id = h.branch_id
              WHERE t.qr_token = ?",
            [$token]
        );
    }
}
