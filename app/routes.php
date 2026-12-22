<?php
declare(strict_types=1);

require APP . '/controllers.php';
require APP . '/admin/controllers.php';
require APP . '/admin/results_schemes.php';

final class Router
{
    private array $routes = [];

    public function add(string $methods, string $pattern, callable|string $handler): void
    {
        $re = '#^' . preg_replace('#\{[a-z_]+\}#', '([^/]+)', $pattern) . '$#';
        $this->routes[] = [explode('|', $methods), $re, $handler];
    }

    public function dispatch(string $method, string $path, callable $fallback): void
    {
        foreach ($this->routes as [$methods, $re, $h]) {
            if (in_array($method, $methods, true) && preg_match($re, $path, $m)) {
                array_shift($m);
                $h(...$m);   // request_path() is already URL-decoded
                return;
            }
        }
        $fallback($method, $path);
    }
}

$R = new Router();

// ---- public utility routes
$R->add('GET', 'sitemap.xml', 'site_sitemap');
$R->add('GET', 'robots.txt', 'site_robots');
$R->add('GET', 'favicon.ico', 'site_favicon');
$R->add('GET', 'api/ticker', 'site_ticker_json');
$R->add('GET', 'search', 'site_search');

// ---- admin
$R->add('GET|POST', 'admin/login', 'admin_login');
$R->add('POST', 'admin/logout', 'admin_logout');
$R->add('GET', 'admin', 'admin_dashboard');
$R->add('GET|POST', 'admin/account', 'admin_account');
$R->add('GET|POST', 'admin/settings', 'admin_settings');
$R->add('GET', 'admin/messages', 'admin_messages');
$R->add('GET', 'admin/messages/{id}', 'admin_message_view');
$R->add('POST', 'admin/messages/{id}/delete', 'admin_message_delete');
$R->add('GET|POST', 'admin/system', 'admin_system');
$R->add('GET|POST', 'admin/labels', 'admin_labels');
$R->add('GET|POST', 'admin/appearance', 'admin_appearance');
$R->add('POST', 'admin/appearance/draft', 'admin_appearance_draft');
$R->add('GET|POST', 'admin/home-design', 'admin_home_design');
$R->add('GET|POST', 'admin/backup', 'admin_backup');
$R->add('GET', 'admin/backup/download/{file}', 'admin_backup_download');

$R->add('GET', 'admin/media', 'admin_media');
$R->add('GET', 'admin/media/list', 'admin_media_list');
$R->add('POST', 'admin/media/upload', 'admin_media_upload');
$R->add('POST', 'admin/media/upload-doc', 'admin_media_upload_doc');
$R->add('POST', 'admin/media/{id}/delete', 'admin_media_delete');

$R->add('GET', 'admin/results', 'admin_results');
$R->add('GET', 'admin/results/schemes', 'admin_result_schemes');
$R->add('POST', 'admin/results/schemes/switch', 'admin_result_schemes_switch');
$R->add('POST', 'admin/results/schemes/setup', 'admin_result_schemes_setup');
$R->add('POST', 'admin/results/schemes/setup-xi', 'admin_result_schemes_setup_xi');
$R->add('GET', 'admin/results/norms', 'admin_result_norms');
$R->add('POST', 'admin/results/norms', 'admin_result_norms');
$R->add('GET|POST', 'admin/results/schemes/new', 'admin_result_scheme_form');
$R->add('POST', 'admin/results/schemes/rule', 'admin_result_rule_add');
$R->add('POST', 'admin/results/schemes/rule/{id}/delete', 'admin_result_rule_delete');
$R->add('GET|POST', 'admin/results/schemes/{id}', 'admin_result_scheme_form');
$R->add('POST', 'admin/results/schemes/{id}/delete', 'admin_result_scheme_delete');
$R->add('GET', 'admin/results/sheet', 'admin_result_sheet');
$R->add('GET', 'admin/results/sheet/marks', 'admin_result_sheet_marks');
$R->add('GET', 'admin/results/sheet-template', 'admin_result_sheet_template');
$R->add('POST', 'admin/results/import-sheet', 'admin_results_import_sheet');
$R->add('GET', 'admin/results/sheet/csv', 'admin_result_sheet_csv');
$R->add('GET|POST', 'admin/results/new', 'admin_result_form');
$R->add('GET|POST', 'admin/results/import', 'admin_results_import');
$R->add('GET|POST', 'admin/results/settings', 'admin_results_settings');
$R->add('GET', 'admin/results/export', 'admin_results_export');
$R->add('GET', 'admin/results/template', 'admin_results_template');
$R->add('POST', 'admin/results/bulk-delete', 'admin_results_bulk_delete');
$R->add('GET|POST', 'admin/results/{id}', 'admin_result_form');
$R->add('POST', 'admin/results/{id}/delete', 'admin_result_delete');

$R->add('GET', 'admin/c/{entity}', 'crud_list');
$R->add('GET|POST', 'admin/c/{entity}/new', fn(string $e) => crud_form($e));
$R->add('GET|POST', 'admin/c/{entity}/{id}', 'crud_form');
$R->add('POST', 'admin/c/{entity}/{id}/delete', 'crud_delete');
$R->add('POST', 'admin/c/{entity}/{id}/move/{dir}', 'crud_move');

$R->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', request_path(), 'site_dispatch');
