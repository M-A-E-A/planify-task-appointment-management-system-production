<?php
// PLANIFY — JSON REST front controller (Phase 1 backend slice; Phase 2 task surface).
// Minimal /api/v1 dispatcher. Exposes auth + task + booking + availability +
// notification + admin surfaces today; later slices add events, sync, insights.
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, private');

require_once __DIR__ . '/../../includes/Database.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../models/Tenant.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/UserRole.php';
require_once __DIR__ . '/../../models/Task.php';
require_once __DIR__ . '/../../models/Booking.php';
require_once __DIR__ . '/../../models/Availability.php';
require_once __DIR__ . '/../../models/Notification.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/TaskController.php';
require_once __DIR__ . '/../../controllers/InsightController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';
require_once __DIR__ . '/../../controllers/AvailabilityController.php';
require_once __DIR__ . '/../../controllers/NotificationController.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

function planify_api_json(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$segments = array_values(array_filter(explode('/', $path), static fn ($s) => $s !== ''));
$resource = $segments[2] ?? '';
$action = $segments[3] ?? '';

$input = [];
if ($method === 'POST' || $method === 'PUT') {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
} elseif ($method === 'GET') {
    $input = $_GET;
}

$response = ['status' => 'error', 'error' => 'Not found.'];
$code = 404;
switch ("$method::$resource::$action") {
    case 'POST::auth::login':
        $response = auth_login($input);
        $code = $response['status'] === 'ok' ? 200 : 401;
        break;
    case 'POST::auth::register':
        $response = auth_register($input);
        $code = $response['status'] === 'ok' ? 201 : 409;
        break;
    case 'POST::auth::logout':
        $response = auth_logout($input);
        $code = 200;
        break;
    case 'GET::auth::me':
        $response = auth_me($input);
        $code = $response['status'] === 'ok' ? 200 : 401;
        break;
    case 'GET::tasks::list':
        $response = task_list($input);
        $code = $response['status'] === 'ok' ? 200 : 401;
        break;
    case 'POST::tasks::create':
        $response = task_create($input);
        $code = $response['status'] === 'ok' ? 201 : 400;
        break;
    case 'POST::tasks::update':
        $response = task_update($input);
        $code = $response['status'] === 'ok' ? 200 : 404;
        break;
    case 'POST::tasks::delete':
        $response = task_delete($input);
        $code = $response['status'] === 'ok' ? 200 : 404;
        break;
    case 'GET::tasks::ics':
        $response = task_ics($input);
        if ($response['status'] === 'ok') {
            http_response_code(200);
            header('Content-Type: text/calendar; charset=utf-8');
            header('Content-Disposition: attachment; filename="planify-tasks.ics"');
            echo (string) $response['ics'];
            exit;
        }
        $code = 401;
        break;
    case 'GET::insights::focus':
        $response = focus_stats($input);
        $code = $response['status'] === 'ok' ? 200 : 401;
        break;
    case 'POST::bookings::create':
        $response = booking_create($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
    case 'POST::bookings::cancel':
        $response = booking_cancel($input);
        $code = $response['status'] === 'ok' ? 200 : 404;
        break;
    case 'POST::bookings::slots':
        $response = booking_slots($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
    case 'GET::availability::list':
        $response = availability_list($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
    case 'POST::availability::set':
        $response = availability_set($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
    case 'POST::availability::exception':
        $response = availability_exception_create($input);
        $code = $response['status'] === 'ok' ? 201 : 400;
        break;
    case 'GET::notifications::list':
        $response = notification_list($input);
        $code = $response['status'] === 'ok' ? 200 : 401;
        break;
    case 'POST::notifications::read':
        $response = notification_read($input);
        $code = $response['status'] === 'ok' ? 200 : 404;
        break;
    case 'POST::notifications::read_all':
        $response = notification_read_all($input);
        $code = $response['status'] === 'ok' ? 200 : 404;
        break;
    case 'POST::notifications::remind':
        $response = notification_remind($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
    case 'GET::admin::stats':
        $response = admin_stats($input);
        $code = $response['status'] === 'ok' ? 200 : 403;
        break;
    case 'GET::admin::tenant':
        $response = admin_tenant($input);
        $code = $response['status'] === 'ok' ? 200 : 403;
        break;
    case 'PUT::admin::tenant':
        $response = admin_tenant_update($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
    case 'GET::admin::analytics':
        $response = admin_analytics($input);
        $code = $response['status'] === 'ok' ? 200 : 403;
        break;
    case 'GET::admin::exports':
        $response = admin_exports($input);
        $code = $response['status'] === 'ok' ? 200 : 403;
        break;
    case 'POST::admin::exports':
        $response = admin_export_create($input);
        $code = $response['status'] === 'ok' ? 201 : 400;
        break;
    case 'POST::admin::deletion':
        $response = admin_deletion_create($input);
        $code = $response['status'] === 'ok' ? 201 : 400;
        break;
    case 'GET::health::ping':
        $response = ['status' => 'ok', 'env' => 'production'];
        $code = 200;
        break;
    case 'POST::import::tasks':
        $response = task_import($input);
        $code = $response['status'] === 'ok' ? 200 : 400;
        break;
}
planify_api_json($code, $response);
