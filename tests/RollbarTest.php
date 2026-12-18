<?php namespace Rollbar;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Rollbar\Payload\Payload;
use Rollbar\Payload\Level;
use Rollbar\Payload\TelemetryEvent;
use Rollbar\Telemetry\EventLevel;
use Rollbar\Telemetry\EventType;
use Rollbar\Telemetry\Telemeter;
use Rollbar\TestHelpers\ArrayLogger;
use Rollbar\Handlers\FatalHandler;

/**
 * Usage of static method Rollbar::logger() is intended here.
 *
 * @SuppressWarnings(PHPMD.StaticAccess)
 */
class RollbarTest extends BaseRollbarTest
{
    private static $simpleConfig = array();

    public function setUp(): void
    {
        self::$simpleConfig['access_token'] = $this->getTestAccessToken();
        self::$simpleConfig['environment'] = 'test';
    }

    public static function setUpBeforeClass(): void
    {
        Rollbar::destroy();
    }
    
    public function testInitWithConfig(): void
    {
        Rollbar::init(self::$simpleConfig);
        
        $this->assertInstanceOf(RollbarLogger::class, Rollbar::logger());
        $this->assertEquals(new Config(self::$simpleConfig), Rollbar::logger()->getConfig());
    }

    public function testDestroyRestoresPreviousErrorAndExceptionHandlers(): void
    {
        $previousErrorHandler = static function () {
            return true;
        };
        $previousExceptionHandler = static function () {
        };

        set_error_handler($previousErrorHandler);
        set_exception_handler($previousExceptionHandler);

        Rollbar::init(self::$simpleConfig, true, true, false);
        Rollbar::destroy();

        $errorHandler = set_error_handler(static function () {
        });
        restore_error_handler();
        $exceptionHandler = set_exception_handler(static function () {
        });
        restore_exception_handler();

        $this->assertSame($previousErrorHandler, $errorHandler);
        $this->assertSame($previousExceptionHandler, $exceptionHandler);

        restore_error_handler();
        restore_exception_handler();
    }

    public function testDestroyDoesNotReplaceHandlersRegisteredAfterRollbar(): void
    {
        Rollbar::init(self::$simpleConfig, true, true, false);

        $laterErrorHandler = static function () {
            return true;
        };
        $laterExceptionHandler = static function () {
        };
        set_error_handler($laterErrorHandler);
        set_exception_handler($laterExceptionHandler);

        Rollbar::destroy();

        $errorHandler = set_error_handler(static function () {
        });
        restore_error_handler();
        $exceptionHandler = set_exception_handler(static function () {
        });
        restore_exception_handler();

        $this->assertSame($laterErrorHandler, $errorHandler);
        $this->assertSame($laterExceptionHandler, $exceptionHandler);

        restore_error_handler();
        restore_exception_handler();
        restore_error_handler();
        restore_exception_handler();
    }

    public function testFatalHandlerCanBeUnregistered(): void
    {
        $handler = new FatalHandler(new RollbarLogger(self::$simpleConfig));
        $handler->register();
        $handler->unregister();

        $this->assertFalse($handler->registered());
        $handler->handle();
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testInitWithLogger(): void
    {
        $logger = $this->getMockBuilder(RollbarLogger::class)->disableOriginalConstructor()->getMock();

        Rollbar::init($logger);
        
        $this->assertSame($logger, Rollbar::logger());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testInitConfigureLogger(): void
    {
        $logger = $this->getMockBuilder(RollbarLogger::class)->disableOriginalConstructor()->getMock();
        $logger->expects($this->once())->method('configure')->with(self::$simpleConfig);

        Rollbar::init($logger);
        Rollbar::init(self::$simpleConfig);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testInitReplaceLogger(): void
    {
        Rollbar::init(self::$simpleConfig);

        $this->assertInstanceOf(RollbarLogger::class, Rollbar::logger());

        $logger = $this->getMockBuilder(RollbarLogger::class)->disableOriginalConstructor()->getMock();

        Rollbar::init($logger);

        $this->assertSame($logger, Rollbar::logger());
    }

    public function testInitTelemeter(): void
    {
        // Default telemeter is enabled
        Rollbar::init(self::$simpleConfig);

        $this->assertInstanceOf(Telemeter::class, Rollbar::getTelemeter());

        // Ensure telemeter is disabled when config is set to false
        Rollbar::init(array_merge(['telemetry' => false], self::$simpleConfig));

        $this->assertNull(Rollbar::getTelemeter());
    }

    public function testLogException(): void
    {
        Rollbar::init(self::$simpleConfig);

        try {
            throw new \Exception('test exception');
        } catch (\Exception $e) {
            Rollbar::log(Level::ERROR, $e);
        }
        
        $this->assertTrue(true);
    }
    
    public function testLogMessage(): void
    {
        Rollbar::init(self::$simpleConfig);
      
        Rollbar::log(Level::INFO, 'testing info level');
      
        $this->assertTrue(true);
    }
    
    public function testLogExtraData(): void
    {
        Rollbar::init(self::$simpleConfig);
        
        $logger = Rollbar::logger();
        $reflection = new \ReflectionClass(get_class($logger));
        $method = $reflection->getMethod('getPayload');

        $payload = $method->invokeArgs(
            $logger,
            array(
                self::$simpleConfig['access_token'],
                Level::INFO,
                'testing extra data',
                array("some_key" => "some value") // key-value additional data
            )
        );
        
        $extra = $payload->getData()->getBody()->getExtra();
        
        $this->assertEquals(
            "some value",
            $extra['some_key']
        );
    }
    
    public function testDebug(): void
    {
        $this->shortcutMethodTestHelper(Level::DEBUG);
    }
    
    public function testInfo(): void
    {
        $this->shortcutMethodTestHelper(Level::INFO);
    }
    
    public function testNotice(): void
    {
        $this->shortcutMethodTestHelper(Level::NOTICE);
    }
    
    public function testWarning(): void
    {
        $this->shortcutMethodTestHelper(Level::WARNING);
    }
    
    public function testError(): void
    {
        $this->shortcutMethodTestHelper(Level::ERROR);
    }
    
    public function testCritical(): void
    {
        $this->shortcutMethodTestHelper(Level::CRITICAL);
    }
    
    public function testAlert(): void
    {
        $this->shortcutMethodTestHelper(Level::ALERT);
    }
    
    public function testEmergency(): void
    {
        $this->shortcutMethodTestHelper(Level::EMERGENCY);
    }

    public function testCaptureTelemetryEvent(): void
    {
        Rollbar::init(self::$simpleConfig);

        $event = Rollbar::captureTelemetryEvent(
            type: EventType::Log,
            level: EventLevel::Info,
            metadata: ['message' => 'test message'],
        );

        self::assertInstanceOf(TelemetryEvent::class, $event);
        self::assertEquals(EventType::Log, $event->type);
        self::assertEquals('test message', $event->body->message);
        self::assertEquals(EventLevel::Info, $event->level);
    }
    
    protected function shortcutMethodTestHelper($level): void
    {
        $message = "shortcutMethodTestHelper: $level";

        $verbose = new ArrayLogger();
        Rollbar::init(array('verbose_logger' => $verbose));

        $result = Rollbar::$level($message);
        $this->assertEquals(1, $verbose->count(Level::INFO, "Attempting to log: [$level] " . $message));
        $this->assertEquals(1, $verbose->count(Level::INFO, 'Occurrence successfully logged'));

        $expected = Rollbar::report($level, $message);
        $this->assertEquals(2, $verbose->count(Level::INFO, "Attempting to log: [$level] " . $message));
        $this->assertEquals(2, $verbose->count(Level::INFO, 'Occurrence successfully logged'));
    }

    public function testBackwardsFlush(): void
    {
        Rollbar::init(self::$simpleConfig);

        Rollbar::flush();
        $this->assertTrue(true);
    }
    
    public function testConfigure(): void
    {
        $expected = 'expectedEnv';
        
        Rollbar::init(self::$simpleConfig);
        
        // functionality under test
        Rollbar::configure(array(
            'environment' => $expected
        ));
        
        // assertion
        $logger = Rollbar::logger();
        $dataBuilder = $logger->getDataBuilder();
        $data = $dataBuilder->makeData(Level::ERROR, "testing", array());
        $payload = new Payload($data, self::$simpleConfig['access_token']);
        
        $this->assertEquals($expected, $payload->getData()->getEnvironment());
    }
    
    public function testEnable(): void
    {
        Rollbar::init(self::$simpleConfig);
        $this->assertTrue(Rollbar::enabled());
        
        Rollbar::disable();
        $this->assertTrue(Rollbar::disabled());
        
        Rollbar::enable();
        $this->assertTrue(Rollbar::enabled());
        
        Rollbar::init(array_merge(
            self::$simpleConfig,
            array('enabled' => false)
        ));
        $this->assertTrue(Rollbar::disabled());
        
        Rollbar::configure(array('enabled' => true));
        $this->assertTrue(Rollbar::enabled());
        
        Rollbar::configure(array('enabled' => false));
        $this->assertTrue(Rollbar::disabled());
    }

    public function testLogUncaughtUnsetLogger(): void
    {
        $sut = new Rollbar;
        $result = $sut::logUncaught('level', new \Exception);
        $expected = new Response(0, "Rollbar Not Initialized");
        $this->assertEquals($expected, $result);
    }

    public function testLogUncaught(): void
    {
        $test = $this;
        Rollbar::init(array_merge(self::$simpleConfig, [
            'check_ignore' => function ($isUncaught) use ($test) {
                $test::assertTrue($isUncaught);
            },
        ]));
        $toLog  = new \Exception;
        $result = Rollbar::logUncaught(Level::ERROR, $toLog);
        $this->assertEquals(200, $result->getStatus());
    }
}
