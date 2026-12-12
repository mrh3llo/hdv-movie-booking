<?php

declare(strict_types=1);

use App\Controllers\AdminUserController;
use App\Controllers\ApiInfoController;
use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\BookingController;
use App\Controllers\AdminCatalogController;
use App\Controllers\AdminBookingController;
use App\Controllers\HealthController;
use App\Controllers\ProfileController;
use App\Controllers\ProvinceController;
use App\Services\AuthService;
use App\Services\BookingService;
use App\Services\AdminCatalogService;
use App\Services\CatalogService;
use App\Services\Mail\LazyMailer;
use App\Services\ProvinceSyncService;
use App\Support\Database;
use App\Support\Logger;
use App\Support\Request;
use App\Support\Response;
use App\Support\Router;

return static function (
    Router $router,
    array $config,
    Database $database,
    Logger $logger
): void {
    $health = new HealthController($config, $database, $logger);
    $info = new ApiInfoController($config);

    // Khởi tạo theo từng yêu cầu để không kết nối CSDL khi chỉ gọi health.
    $authService = static fn (): AuthService => new AuthService(
        $database->pdo(),
        $config,
        new LazyMailer($config, $logger),
        $logger
    );
    $provinceService = static fn (): ProvinceSyncService => new ProvinceSyncService($database->pdo());
    $catalogService = static fn (): CatalogService => new CatalogService($database->pdo());
    $bookingService = static fn (): BookingService => new BookingService(
        $database->pdo(),
        new LazyMailer($config, $logger),
        $logger
    );
    $adminCatalogService = static fn (): AdminCatalogService => new AdminCatalogService($database->pdo());

    $router->get('/health', [$health, 'show']);
    $router->get('/api/v1/health', [$health, 'show']);
    $router->get('/api/v1', [$info, 'show']);

    $router->get('/api/v1/provinces', static fn (Request $request): Response => (new ProvinceController($provinceService()))->index($request));
    $router->get('/api/v1/genres', static fn (Request $request): Response => (new CatalogController($catalogService()))->genres($request));
    $router->get('/api/v1/movies', static fn (Request $request): Response => (new CatalogController($catalogService()))->movies($request));
    $router->get('/api/v1/movies/{id}', static fn (Request $request, array $params): Response => (new CatalogController($catalogService()))->movie($request, $params));
    $router->get('/api/v1/cinemas', static fn (Request $request): Response => (new CatalogController($catalogService()))->cinemas($request));
    $router->get('/api/v1/cinemas/{id}', static fn (Request $request, array $params): Response => (new CatalogController($catalogService()))->cinema($request, $params));
    $router->get('/api/v1/screenings', static fn (Request $request): Response => (new CatalogController($catalogService()))->screenings($request));
    $router->get('/api/v1/screenings/{id}/seats', static fn (Request $request, array $params): Response => (new CatalogController($catalogService()))->screeningSeats($request, $params));
    $router->post('/api/v1/seat-holds', static fn (Request $request): Response => (new BookingController($bookingService(), $authService()))->hold($request));
    $router->post('/api/v1/bookings', static fn (Request $request): Response => (new BookingController($bookingService(), $authService()))->create($request));
    $router->post('/api/v1/bookings/{id}/payment', static fn (Request $request, array $params): Response => (new BookingController($bookingService(), $authService()))->payment($request, $params));
    $router->get('/api/v1/me/bookings', static fn (Request $request): Response => (new BookingController($bookingService(), $authService()))->history($request));
    $router->get('/api/v1/me/tickets', static fn (Request $request): Response => (new BookingController($bookingService(), $authService()))->tickets($request));

    $router->post('/api/v1/auth/register', static fn (Request $request): Response => (new AuthController($authService()))->register($request));
    $router->post('/api/v1/auth/email-verifications', static fn (Request $request): Response => (new AuthController($authService()))->verifyEmail($request));
    $router->post('/api/v1/auth/email-verification-requests', static fn (Request $request): Response => (new AuthController($authService()))->resendVerification($request));
    $router->post('/api/v1/auth/login', static fn (Request $request): Response => (new AuthController($authService()))->login($request));
    $router->post('/api/v1/auth/logout', static fn (Request $request): Response => (new AuthController($authService()))->logout($request));
    $router->post('/api/v1/auth/password-reset-requests', static fn (Request $request): Response => (new AuthController($authService()))->requestPasswordReset($request));
    $router->post('/api/v1/auth/password-resets', static fn (Request $request): Response => (new AuthController($authService()))->resetPassword($request));

    $router->get('/api/v1/me', static fn (Request $request): Response => (new ProfileController($authService()))->show($request));
    $router->patch('/api/v1/me', static fn (Request $request): Response => (new ProfileController($authService()))->update($request));
    $router->post('/api/v1/me/password-changes', static fn (Request $request): Response => (new ProfileController($authService()))->changePassword($request));

    $router->get('/api/v1/admin/users', static fn (Request $request): Response => (new AdminUserController($authService()))->index($request));
    $router->get('/api/v1/admin/users/{userId}', static fn (Request $request, array $params): Response => (new AdminUserController($authService()))->show($request, (string) ($params['userId'] ?? '')));
    $router->patch('/api/v1/admin/users/{userId}', static fn (Request $request, array $params): Response => (new AdminUserController($authService()))->update($request, (string) ($params['userId'] ?? '')));

    $adminGenres = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->genres($request, $params);
    $router->get('/api/v1/admin/genres', $adminGenres);
    $router->post('/api/v1/admin/genres', $adminGenres);
    $router->patch('/api/v1/admin/genres/{id}', $adminGenres);
    $router->delete('/api/v1/admin/genres/{id}', $adminGenres);

    $adminMovies = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->movies($request, $params);
    $router->get('/api/v1/admin/movies', $adminMovies);
    $router->post('/api/v1/admin/movies', $adminMovies);
    $router->patch('/api/v1/admin/movies/{id}', $adminMovies);
    $router->delete('/api/v1/admin/movies/{id}', $adminMovies);

    $adminCinemas = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->cinemas($request, $params);
    $router->get('/api/v1/admin/cinemas', $adminCinemas);
    $router->post('/api/v1/admin/cinemas', $adminCinemas);
    $router->patch('/api/v1/admin/cinemas/{id}', $adminCinemas);
    $router->delete('/api/v1/admin/cinemas/{id}', $adminCinemas);

    $adminAuditoriums = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->auditoriums($request, $params);
    $router->get('/api/v1/admin/auditoriums', $adminAuditoriums);
    $router->post('/api/v1/admin/auditoriums', $adminAuditoriums);
    $router->patch('/api/v1/admin/auditoriums/{id}', $adminAuditoriums);
    $router->delete('/api/v1/admin/auditoriums/{id}', $adminAuditoriums);

    $adminSeatTypes = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->seatTypes($request, $params);
    $router->get('/api/v1/admin/seat-types', $adminSeatTypes);
    $router->post('/api/v1/admin/seat-types', $adminSeatTypes);
    $router->patch('/api/v1/admin/seat-types/{id}', $adminSeatTypes);

    $adminSeats = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->seats($request, $params);
    $router->get('/api/v1/admin/seats', $adminSeats);
    $router->post('/api/v1/admin/seats', $adminSeats);
    $router->patch('/api/v1/admin/seats/{id}', $adminSeats);
    $router->delete('/api/v1/admin/seats/{id}', $adminSeats);

    $adminScreenings = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->screenings($request, $params);
    $router->get('/api/v1/admin/screenings', $adminScreenings);
    $router->post('/api/v1/admin/screenings', $adminScreenings);
    $router->patch('/api/v1/admin/screenings/{id}', $adminScreenings);
    $router->delete('/api/v1/admin/screenings/{id}', $adminScreenings);

    $adminPolicies = static fn (Request $request, array $params = []): Response => (new AdminCatalogController($adminCatalogService(), $authService()))->policies($request, $params);
    $router->get('/api/v1/admin/policies', $adminPolicies);
    $router->post('/api/v1/admin/policies', $adminPolicies);
    $router->patch('/api/v1/admin/policies/{id}', $adminPolicies);
    $router->delete('/api/v1/admin/policies/{id}', $adminPolicies);

    $router->get('/api/v1/admin/bookings', static fn (Request $request): Response => (new AdminBookingController($database->pdo(), $authService()))->bookings($request));
    $router->get('/api/v1/admin/tickets', static fn (Request $request): Response => (new AdminBookingController($database->pdo(), $authService()))->tickets($request));
};
