<?php
/** @var string $content */
/** @var array<string,mixed>|null $authUser */
/** @var array<int,array{type:string,message:string}> $flashes */
use App\Core\Auth;

$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$current = is_string($current) ? $current : '/';

$nav = [];
$nav[] = ['movies', 'Movies'];
if ($authUser === null) {
    $nav[] = ['login', 'Sign in'];
} else {
    $role = (string) $authUser['role'];
    $staffRole = (string) ($authUser['staff_role'] ?? '');
    if ($role === 'Customer') {
        $nav[] = ['my-bookings', 'My bookings'];
    }
    if ($role === 'Admin' || $staffRole === 'Manager') {
        $nav = [];
        $nav[] = ['admin', 'Dashboard'];
        $nav[] = ['admin/showtimes', 'Showtimes'];
        $nav[] = ['admin/reports', 'Reports'];
        if ($role === 'Admin') {
            $nav[] = ['admin/movies', 'Movies'];
            $nav[] = ['admin/branches', 'Branches'];
            $nav[] = ['admin/halls', 'Halls'];
            $nav[] = ['admin/staff', 'Staff'];
            $nav[] = ['admin/coupons', 'Coupons'];
        }
        $nav[] = ['staff/counter', 'Box office'];
        $nav[] = ['scan', 'Verify ticket'];
        $nav[] = ['movies', 'Site'];
    } elseif ($role === 'Employee') {
        $nav = [];
        $nav[] = ['staff/counter', 'Box office'];
        $nav[] = ['scan', 'Verify ticket'];
        $nav[] = ['movies', 'Movies'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(isset($title) ? $title : 'Cinema') ?> - <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= e(url('movies')) ?>">
            <span class="logo-mark">&#127916;</span>
            <span>Cairo Cinema</span>
        </a>
        <nav class="main-nav">
            <?php foreach ($nav as $item): ?>
                <?php $href = url($item[0]); ?>
                <a href="<?= e($href) ?>" class="<?= strpos($current, rtrim(parse_url($href, PHP_URL_PATH) ?: '', '/')) === 0 ? 'active' : '' ?>"><?= e($item[1]) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-user">
            <?php if ($authUser !== null): ?>
                <span class="avatar"><?= e(strtoupper(substr((string) $authUser['name'], 0, 1))) ?></span>
                <span class="muted small">
                    <?= e($authUser['name']) ?>
                    <?php if ($authUser['role'] === 'Admin'): ?>(Admin)<?php elseif (!empty($authUser['staff_role'])): ?>(<?= e($authUser['staff_role']) ?>)<?php endif; ?>
                </span>
                <form method="post" action="<?= e(url('logout')) ?>" style="margin:0">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-soft btn-sm" href="<?= e(url('register')) ?>">Create account</a>
                <a class="btn btn-sm" href="<?= e(url('login')) ?>">Sign in</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="container" style="padding-top:22px;padding-bottom:10px">
    <?php foreach ($flashes as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container spread">
        <span><?= e($appName) ?> &middot; Benha University, Faculty of Computers and Artificial Intelligence &middot; Software Engineering project</span>
        <span class="small">PHP &amp; MySQL &middot; demo data, sandbox payments</span>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
