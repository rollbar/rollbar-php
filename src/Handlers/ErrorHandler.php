<?php declare(strict_types=1);

namespace Rollbar\Handlers;

use Rollbar\Payload\Level;

class ErrorHandler extends AbstractHandler
{
    #[\Override]
    public function register()
    {
        $this->previousHandler = set_error_handler(array($this, 'handle'));

        parent::register();
    }

    /**
     * Removes the error handler and restores the previous one.
     *
     * @since 4.3.0
     */
    #[\Override]
    public function unregister(): void
    {
        if (!$this->registered()) {
            return;
        }

        $handler = $this->previousHandler ?? static function () {
            return false;
        };
        // Set a temporary error handler to capture the current one so we can check if it's our own handler.
        $currentHandler = set_error_handler($handler);

        if ($this->isSelfHandler($currentHandler)) {
            restore_error_handler();
            restore_error_handler();
            $this->previousHandler = null;
        } else {
            // If the current handler is not our own, just restore the previous one.
            restore_error_handler();
        }

        parent::unregister();
    }

    #[\Override]
    public function handle(...$args)
    {
        if (!$this->registered()) {
            return $this->previousHandler ? ($this->previousHandler)(...$args) : false;
        }

        parent::handle(...$args);

        if (count($args) < 2) {
            throw new \Exception('No $errno or $errstr to be passed to the error handler.');
        }

        $errno = $args[0];
        $errstr = $args[1];
        $errfile = $args[2] ?: null;
        $errline = $args[3] ?: null;

        if ($this->previousHandler) {
            $stop_processing = ($this->previousHandler)($errno, $errstr, $errfile, $errline);
            if ($stop_processing) {
                return $stop_processing;
            }
        }

        if ($this->logger()->shouldIgnoreError($errno)) {
            return false;
        }

        $exception = $this->logger()->
                            getDataBuilder()->
                            generateErrorWrapper($errno, $errstr, $errfile, $errline);
        $this->logger()->report(Level::ERROR, $exception, isUncaught: true);

        return false;
    }
}
