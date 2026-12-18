<?php declare(strict_types=1);

namespace Rollbar\Handlers;

use Rollbar\Rollbar;
use Rollbar\RollbarLogger;
use Rollbar\Payload\Level;

class ExceptionHandler extends AbstractHandler
{
    #[\Override]
    public function register()
    {
        $this->previousHandler = set_exception_handler(array($this, 'handle'));
        
        parent::register();
    }

    /**
     * Removes the exception handler and restores the previous one.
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
        };
        // Set a temporary exception handler to capture the current one so we can check if it's our own handler.
        $currentHandler = set_exception_handler($handler);

        if ($this->isSelfHandler($currentHandler)) {
            restore_exception_handler();
            restore_exception_handler();
            $this->previousHandler = null;
        } else {
            // If the current handler is not our own, just restore the previous one.
            restore_exception_handler();
        }

        parent::unregister();
    }

    #[\Override]
    public function handle(...$args)
    {
        if (!$this->registered()) {
            if ($this->previousHandler !== null) {
                return ($this->previousHandler)(...$args);
            }

            if (isset($args[0]) && $args[0] instanceof \Throwable) {
                throw $args[0];
            }

            return;
        }

        parent::handle(...$args);

        if (count($args) < 1) {
            throw new \Exception('No exception to be passed to the exception handler.');
        }
        
        $exception = $args[0];
        $this->logger()->report(Level::ERROR, $exception, isUncaught: true);

        // if there was no prior handler, then we toss that exception
        if ($this->previousHandler === null) {
            throw $exception;
        }

        // otherwise we overrode a previous handler, so restore it and call it
        restore_exception_handler();
        ($this->previousHandler)($exception);
    }
}
