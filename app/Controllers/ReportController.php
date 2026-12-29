<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\DB;
use App\Services\ReportService;

/**
 * Sales, revenue, refunds and occupancy reports with CSV export (requirement 17).
 */
final class ReportController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['Admin', 'Employee']);
        $filters = $this->filters();
        $service = new ReportService();

        $this->view('admin/reports', [
            'title'      => 'Reports',
            'filters'    => $filters,
            'summary'    => $service->summary($filters),
            'byDay'      => $service->byDay($filters),
            'byMovie'    => $service->byMovie($filters),
            'occupancy'  => $service->occupancy($filters),
            'branches'   => DB::all('SELECT branch_id, name FROM branch ORDER BY name'),
            'movies'     => DB::all('SELECT movie_id, title FROM movie ORDER BY title'),
            'branchLocked' => Auth::isManager(),
        ]);
    }

    public function csv(): void
    {
        Auth::requireRole(['Admin', 'Employee']);
        $filters = $this->filters();
        $service = new ReportService();

        $summary = $service->summary($filters);
        $byDay   = $service->byDay($filters);
        $byMovie = $service->byMovie($filters);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="cinema-report-' . $filters['from'] . '-to-' . $filters['to'] . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Cinema ticket booking report']);
        fputcsv($out, ['From', $filters['from'], 'To', $filters['to']]);
        fputcsv($out, []);
        fputcsv($out, ['Gross revenue', number_format($summary['gross'], 2, '.', '')]);
        fputcsv($out, ['Refunds', number_format($summary['refunds'], 2, '.', '')]);
        fputcsv($out, ['Net revenue', number_format($summary['net'], 2, '.', '')]);
        fputcsv($out, ['Bookings', $summary['bookings']]);
        fputcsv($out, ['Seats sold', $summary['seats']]);
        fputcsv($out, []);
        fputcsv($out, ['Revenue by day']);
        fputcsv($out, ['Date', 'Payments', 'Gross', 'Refunds']);
        foreach ($byDay as $row) {
            fputcsv($out, [$row['day'], $row['payments'], $row['gross'], $row['refunds']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Revenue by movie']);
        fputcsv($out, ['Movie', 'Payments', 'Gross', 'Refunds']);
        foreach ($byMovie as $row) {
            fputcsv($out, [$row['title'], $row['payments'], $row['gross'], $row['refunds']]);
        }
        fclose($out);
        exit;
    }

    /**
     * @return array<string,mixed>
     */
    private function filters(): array
    {
        $from = isset($_GET['from']) && $_GET['from'] !== '' ? (string) $_GET['from'] : date('Y-m-01');
        $to   = isset($_GET['to']) && $_GET['to'] !== '' ? (string) $_GET['to'] : date('Y-m-d');

        $branchId = null;
        if (Auth::isManager()) {
            $branchId = Auth::branchId();
        } elseif (isset($_GET['branch_id']) && $_GET['branch_id'] !== '') {
            $branchId = (int) $_GET['branch_id'];
        }

        $movieId = isset($_GET['movie_id']) && $_GET['movie_id'] !== '' ? (int) $_GET['movie_id'] : null;

        return [
            'from'      => date('Y-m-d', (int) strtotime($from)),
            'to'        => date('Y-m-d', (int) strtotime($to)),
            'branch_id' => $branchId,
            'movie_id'  => $movieId,
        ];
    }
}
