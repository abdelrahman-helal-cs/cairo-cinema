<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\DB;
use App\Core\View;
use App\Services\MovieService;

final class MovieController extends Controller
{
    public function home(): void
    {
        $service  = new MovieService();
        $filters  = $this->filters();
        $nowShowing = $service->search($filters, 'NowShowing');
        $comingSoon = $service->search([], 'ComingSoon');

        $this->view('home', [
            'title'      => 'Now showing',
            'movies'     => $nowShowing,
            'comingSoon' => $comingSoon,
            'filters'    => $filters,
            'genres'     => $service->genres(),
            'languages'  => $service->languages(),
            'branches'   => DB::all('SELECT branch_id, name, city FROM branch WHERE active = 1 ORDER BY name'),
            'hasFilters' => $this->hasFilters($filters),
        ]);
    }

    public function index(): void
    {
        $this->home();
    }

    /**
     * @param array<string,string|null> $params
     */
    public function show(array $params): void
    {
        $service = new MovieService();
        $movie   = $service->find((int) ($params['id'] ?? 0));
        if ($movie === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Movie not found']);
            return;
        }

        $date = isset($_GET['date']) ? (string) $_GET['date'] : null;

        $this->view('movie', [
            'title'     => $movie['title'],
            'movie'     => $movie,
            'groups'    => $service->showtimesByBranch((int) $movie['movie_id'], $date),
            'date'      => $date,
        ]);
    }

    /**
     * @param array<string,string|null> $params
     */
    public function showtimes(array $params): void
    {
        $this->show($params);
    }

    /**
     * @return array<string,string>
     */
    private function filters(): array
    {
        $filters = [];
        foreach (['q', 'genre', 'language', 'branch', 'date'] as $key) {
            $value = isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }
        return $filters;
    }

    /**
     * @param array<string,string> $filters
     */
    private function hasFilters(array $filters): bool
    {
        return $filters !== [];
    }
}
