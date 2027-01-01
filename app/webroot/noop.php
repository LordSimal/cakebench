<?php
// Empty request: the cost of PHP itself, as a reference for the other requests.
if (isset($_SERVER['BENCH_STATS'])) {
    file_put_contents($_SERVER['BENCH_STATS'], json_encode(['peak' => memory_get_peak_usage(), 'files' => 1, 'status' => 200]));
}
