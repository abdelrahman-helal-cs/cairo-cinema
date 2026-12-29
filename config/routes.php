<?php
/**
 * Route table. Pattern placeholders ({id}) are passed to the action as an array.
 *
 * @var \App\Core\Router $router
 */

// Public catalogue
$router->get('/', 'MovieController@home');
$router->get('/movies', 'MovieController@index');
$router->get('/movie/{id}', 'MovieController@show');
$router->get('/showtimes', 'MovieController@showtimes');

// Authentication
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout');

// Booking flow (customer)
$router->get('/book/{id}', 'BookingController@seats');
$router->post('/hold', 'BookingController@hold');
$router->get('/checkout/{reference}', 'BookingController@checkout');
$router->post('/checkout/{reference}', 'BookingController@applyCoupon');
$router->post('/booking/{reference}/cancel', 'BookingController@cancel');
$router->get('/booking/{reference}', 'BookingController@show');
$router->get('/my-bookings', 'BookingController@index');

// Payment
$router->post('/pay/{reference}', 'PaymentController@start');
$router->get('/gateway/{gatewayRef}', 'PaymentController@gateway');
$router->post('/gateway/{gatewayRef}', 'PaymentController@gatewayResult');
$router->post('/payment/callback', 'PaymentController@callback');

// Tickets
$router->get('/ticket/{token}', 'TicketController@show');
$router->get('/scan', 'TicketController@scanner');
$router->post('/scan', 'TicketController@verify');

// Staff counter
$router->get('/staff/counter', 'StaffController@counter');
$router->post('/staff/counter/sell', 'StaffController@sell');
$router->post('/staff/counter/resend', 'StaffController@resend');
$router->post('/staff/counter/cash/{reference}', 'StaffController@cash');

// Admin dashboard and catalogue management
$router->get('/admin', 'AdminController@dashboard');

$router->get('/admin/movies', 'AdminController@movies');
$router->get('/admin/movies/new', 'AdminController@movieForm');
$router->post('/admin/movies', 'AdminController@saveMovie');
$router->get('/admin/movies/{id}/edit', 'AdminController@movieForm');
$router->post('/admin/movies/{id}', 'AdminController@saveMovie');
$router->post('/admin/movies/{id}/delete', 'AdminController@deleteMovie');

$router->get('/admin/branches', 'AdminController@branches');
$router->post('/admin/branches', 'AdminController@saveBranch');
$router->post('/admin/branches/{id}/toggle', 'AdminController@toggleBranch');

$router->get('/admin/halls', 'AdminController@halls');
$router->post('/admin/halls', 'AdminController@saveHall');
$router->get('/admin/halls/{id}/seats', 'AdminController@seatLayout');
$router->post('/admin/halls/{id}/seats', 'AdminController@updateSeatLayout');
$router->post('/admin/seats/{id}/block', 'AdminController@toggleSeat');

$router->get('/admin/showtimes', 'AdminController@showtimes');
$router->get('/admin/showtimes/new', 'AdminController@showtimeForm');
$router->post('/admin/showtimes', 'AdminController@saveShowtime');
$router->get('/admin/showtimes/{id}/edit', 'AdminController@showtimeForm');
$router->post('/admin/showtimes/{id}', 'AdminController@saveShowtime');
$router->post('/admin/showtimes/{id}/cancel', 'AdminController@cancelShowtime');

$router->get('/admin/staff', 'AdminController@staff');
$router->post('/admin/staff', 'AdminController@saveStaff');
$router->post('/admin/staff/{id}/toggle', 'AdminController@toggleStaff');

$router->get('/admin/coupons', 'AdminController@coupons');
$router->post('/admin/coupons', 'AdminController@saveCoupon');
$router->post('/admin/coupons/{id}/delete', 'AdminController@deleteCoupon');

// Reports
$router->get('/admin/reports', 'ReportController@index');
$router->get('/admin/reports/csv', 'ReportController@csv');
