<?php namespace Rollbar\Handlers;

use Rollbar\Rollbar;
use Rollbar\RollbarLogger;
use Rollbar\BaseRollbarTest;
use Rollbar\Handlers\ErrorHandler;

/**
 * TODO: consider using $this->useErrorHandler to deal with stopping the
 * PHPUnit's error handler instead of set_error_handler()
 */
class ErrorHandlerTest extends BaseRollbarTest
{
    public function setUp(): void
    {
        self::$simpleConfig['access_token'] = $this->getTestAccessToken();
        self::$simpleConfig['included_errno'] = E_ALL;
        self::$simpleConfig['environment'] = 'test';
        
        parent::setUp();
    }

    private static array $simpleConfig = array();
    
    public function testPreviousErrorHandler(): void
    {
        $testCase = $this;
        
        set_error_handler(function () use ($testCase) {
            
            $testCase->assertTrue(true, "Previous error handler invoked.");
        });
        
        Rollbar::init(self::$simpleConfig);
        
        @trigger_error(E_USER_ERROR);
        // Unregister the error handler set by Rollbar.
        Rollbar::destroy();
        restore_error_handler();
    }

    public function testUnregisteredHandlerPassesErrorToPreviousHandler(): void
    {
        $previousHandlerCalled = false;
        set_error_handler(static function () use (&$previousHandlerCalled) {
            $previousHandlerCalled = true;
        });

        $handler = new ErrorHandler(new RollbarLogger(self::$simpleConfig));
        $handler->register();
        set_error_handler(static function () {
        });

        try {
            $handler->unregister();
            $handler->handle(E_USER_WARNING, 'test error', __FILE__, __LINE__);

            $this->assertTrue($previousHandlerCalled);
        } finally {
            if ($handler->registered()) {
                $handler->unregister();
            }

            restore_error_handler();
            restore_error_handler();
            restore_error_handler();
        }
    }
    
    public function testRegister(): void
    {
        $handler = $this->getMockBuilder(ErrorHandler::class)
                        ->setConstructorArgs(array(new RollbarLogger(self::$simpleConfig)))
                        ->onlyMethods(array('handle'))
                        ->getMock();
                        
        $handler->expects($this->once())
                ->method('handle');
        
        $handler->register();
        
        trigger_error(E_USER_ERROR);
        $handler->unregister();
    }
    
    public function testHandle(): void
    {
        $logger = $this->getMockBuilder(RollbarLogger::class)
                        ->setConstructorArgs(array(self::$simpleConfig))
                        ->onlyMethods(array('report'))
                        ->getMock();
        
        $logger->expects($this->once())
                ->method('report');
        
        /**
         * Disable PHPUnit's error handler as it would get triggered as the
         * previously set error handler. No need for that here.
         */
        $phpunitHandler = set_error_handler(function () {
        });
        
        $handler = new ErrorHandler($logger);
        $handler->register();
        
        $handler->handle(E_USER_ERROR, "", "", "");
        
        /**
         * Clean up the error handler set up for this test.
         */
        $handler->unregister();
        restore_error_handler();
    }
}
