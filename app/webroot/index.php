<?php
declare(strict_types=1);

// Front controller, executed by `php-cgi -T` with a full request lifecycle per hit.
use App\Application;
use Cake\Http\Server;

// php-cgi -T cannot replay a request body, so POST data arrives in the environment.
if (isset($_SERVER['BENCH_POST'])) {
    parse_str($_SERVER['BENCH_POST'], $_POST);
}

require dirname(__DIR__) . '/boot.php';

$server = new Server(new Application(dirname(__DIR__) . '/config'));
$server->emit($server->run());

if (isset($_SERVER['BENCH_STATS'])) {
    file_put_contents($_SERVER['BENCH_STATS'], json_encode([
        'peak' => memory_get_peak_usage(),
        'files' => count(get_included_files()),
        'status' => http_response_code(),
    ]));
}
