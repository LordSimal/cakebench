<?php
declare(strict_types=1);

/**
 * Boots one CakePHP target ("5.x" or "6.x") with the shared sample application.
 *
 * Expects the environment variable BENCH_TARGET. Everything lives below
 * BENCH_WORK, a tmpfs inside the container, so no measurement touches the
 * (slow) bind mount.
 */
$target = getenv('BENCH_TARGET') ?: exit("BENCH_TARGET is missing\n");
$work = getenv('BENCH_WORK') ?: '/work';

define('BENCH_TARGET', $target);
// Targets are named "<major>.x", optionally with a suffix (e.g. "5.x-control").
define('CAKE_MAJOR', (int)$target);

const DS = DIRECTORY_SEPARATOR;
const ROOT = __DIR__;
const APP_DIR = 'src';
const APP = ROOT . DS . 'src' . DS;
const CONFIG = ROOT . DS . 'config' . DS;
const WWW_ROOT = ROOT . DS . 'webroot' . DS;
const RESOURCES = ROOT . DS . 'resources' . DS;
const TESTS = ROOT . DS . 'tests' . DS;
define('TMP', $work . '/var/' . $target . '/');
define('LOGS', TMP . 'logs/');
define('CACHE', TMP . 'cache/');
define('CAKE_CORE_INCLUDE_PATH', $work . '/targets/' . $target);
const CORE_PATH = CAKE_CORE_INCLUDE_PATH . DS;
const CAKE = CORE_PATH . 'src' . DS;

$loader = require CAKE_CORE_INCLUDE_PATH . '/vendor/autoload.php';
// The few classes whose API differs between majors live in app/variants.
$loader->addPsr4('App\\', [ROOT . '/variants/' . CAKE_MAJOR . '.x/', APP]);

return $loader;
