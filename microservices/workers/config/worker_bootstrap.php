<?php

const WORKER_FAILURE_EXIT_DELAY_SECONDS = 3;

$workerFinishedSuccessfully = false;

register_shutdown_function(
    static function () use (&$workerFinishedSuccessfully): void {
        if ($workerFinishedSuccessfully) {
            return;
        }

        sleep(WORKER_FAILURE_EXIT_DELAY_SECONDS);
    }
);

require __DIR__ . '/bootstrap.php';
