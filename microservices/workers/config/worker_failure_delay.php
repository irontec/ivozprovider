<?php

final class WorkerFailureDelay
{
    private const EXIT_DELAY_SECONDS = 3;

    private static bool $finishedSuccessfully = false;
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        register_shutdown_function(static function (): void {
            if (!self::$finishedSuccessfully) {
                sleep(self::EXIT_DELAY_SECONDS);
            }
        });
    }

    public static function markFinished(): void
    {
        self::$finishedSuccessfully = true;
    }
}
