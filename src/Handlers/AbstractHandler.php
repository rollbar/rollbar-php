<?php declare(strict_types=1);

namespace Rollbar\Handlers;

use Rollbar\Rollbar;
use Rollbar\RollbarLogger;
use Rollbar\Payload\Level;

abstract class AbstractHandler
{
    protected $registered = false;
    
    protected $previousHandler = null;
    
    public function __construct(
        protected RollbarLogger $logger
    ) {
    }
    
    public function logger()
    {
        return $this->logger;
    }
    
    public function registered()
    {
        return $this->registered;
    }
    
    public function handle(...$args)
    {
        if (!$this->registered()) {
            throw new \Exception(get_class($this) . ' has not been set up.');
        }
    }
    
    public function register()
    {
        $this->registered = true;
    }

    /**
     * Marks the handler as unregistered.
     *
     * This method should be overridden by subclasses to perform any necessary cleanup when the handler is unregistered.
     *
     * @since 4.3.0
     */
    public function unregister(): void
    {
        $this->registered = false;
    }

    /**
     * Returns true if the given handler is this handler's own handle method.
     *
     * @param callable|array<object, string>|array<class-string, string>|null $handler
     *
     * @since 4.3.0
     */
    protected function isSelfHandler(array|callable|null $handler): bool
    {
        return is_array($handler) &&
            isset($handler[0], $handler[1]) &&
            $handler[0] === $this &&
            $handler[1] === 'handle';
    }
}
