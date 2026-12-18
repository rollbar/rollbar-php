<?php namespace Rollbar;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Rollbar\Payload\Level;

class LevelFactoryTest extends BaseRollbarTest
{
    #[DataProvider('isValidLevelProvider')]
    public function testIsValidLevelProvider(string $level, bool $expected): void
    {
        self::assertSame(
            $expected,
            LevelFactory::isValidLevel($level)
        );
    }

    public static function isValidLevelProvider(): array
    {
        $data = [
            [Level::EMERGENCY],
            [Level::ALERT],
            [Level::CRITICAL],
            [Level::ERROR],
            [Level::WARNING],
            [Level::NOTICE],
            [Level::INFO],
            [Level::DEBUG],
        ];
        foreach ($data as &$testParams) {
            $testParams[] = true;
        }
        $data[] = ['test-stub', false];
        return $data;
    }

    public function testFromNameInvalid(): void
    {
        self::assertNull(LevelFactory::fromName('not a level'));
    }

    #[TestWith([Level::EMERGENCY])]
    #[TestWith([Level::ALERT])]
    #[TestWith([Level::CRITICAL])]
    #[TestWith([Level::ERROR])]
    #[TestWith([Level::WARNING])]
    #[TestWith([Level::NOTICE])]
    #[TestWith([Level::INFO])]
    #[TestWith([Level::DEBUG])]
    public function testFromName(string $level): void
    {
        self::assertInstanceOf(
            Level::class,
            LevelFactory::fromName($level)
        );
    }

    #[DataProvider('fromNameOrInstanceProvider')]
    public function testFromNameOrInstance(Level|string $level): void
    {
        self::assertInstanceOf(
            Level::class,
            LevelFactory::fromName($level)
        );
    }

    public static function fromNameOrInstanceProvider(): array
    {
        return [
            [Level::EMERGENCY],
            [Level::ALERT],
            [LevelFactory::fromName(Level::CRITICAL)],
            [Level::ERROR],
            [Level::WARNING],
            [LevelFactory::fromName(Level::NOTICE)],
            [LevelFactory::fromName(Level::INFO)],
            [Level::DEBUG],
        ];
    }
}
