<?php declare(strict_types=1);

namespace Rollbar\Handlers;

use Rollbar\Rollbar;
use Rollbar\RollbarLogger;
use Rollbar\Payload\Level;

/**
 * Previously registered shutdown functions will be called automatically by PHP.
 * There is no need to invoke them manually, unline with ErrorHandler class
 * and set_error_handler function.
 */
class FatalHandler extends AbstractHandler
{
    /**
     * Keep active handlers alive while shutdown callbacks hold only weak references.
     *
     * @var array<int> $registeredHandlers Active fatal handlers.
     */
    private static array $registeredHandlers = [];

    private const FATAL_ERRORS = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

    #[\Override]
    public function register()
    {
        $handlerId = spl_object_id($this);
        self::$registeredHandlers[$handlerId] = $this;
        $handlerReference = \WeakReference::create($this);

        \register_shutdown_function(static function () use ($handlerReference) {
            $handler = $handlerReference->get();
            if ($handler !== null) {
                $handler->handle();
            }
        });
        
        parent::register();
    }

    /**
     * Removes the fatal handler.
     *
     * @since 4.3.0
     */
    #[\Override]
    public function unregister(): void
    {
        unset(self::$registeredHandlers[spl_object_id($this)]);
        parent::unregister();
    }

    #[\Override]
    public function handle(...$args)
    {
        if (!$this->registered()) {
            return;
        }

        parent::handle(...$args);
        
        $lastError = error_get_last();
        
        if ($this->isFatal($lastError)) {
            $errno = $lastError['type'];
            $errstr = $lastError['message'];
            $errfile = $lastError['file'];
            $errline = $lastError['line'];
            
            $exception = $this->logger()->
                                getDataBuilder()->
                                generateErrorWrapper($errno, $errstr, $errfile, $errline);
            $this->logger()->report(Level::CRITICAL, $exception, isUncaught: true);
        }
    }
    
    /**
     * Check if the error triggered is indeed a fatal error.
     *
     * @var array $lastError Information fetched from error_get_last().
     *
     * @return bool
     */
    protected function isFatal($lastError)
    {
        return
            null !== $lastError &&
            in_array($lastError['type'], self::FATAL_ERRORS, true) &&
            // don't log uncaught exceptions as they were handled by exceptionHandler()
            !(isset($lastError['message']) &&
                str_starts_with($lastError['message'], 'Uncaught'));
    }
}
