<?php
// Prepended to CLI runs when measuring memory.
register_shutdown_function(static fn() => fwrite(STDERR, (string)memory_get_peak_usage()));
