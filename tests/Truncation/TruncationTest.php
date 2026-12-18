<?php

namespace Rollbar\Truncation;

use PHPUnit\Framework\Attributes\DataProvider;
use Rollbar\Config;
use Rollbar\BaseRollbarTest;
use Rollbar\Payload\EncodedPayload;
use Rollbar\TestHelpers\CustomTruncation;

class TruncationTest extends BaseRollbarTest
{
    private Truncation $truncate;

    public function setUp(): void
    {
        $config = new Config(array('access_token' => $this->getTestAccessToken()));
        $this->truncate = new Truncation($config);
    }
    
    public function testCustomTruncation(): void
    {
        $config = new Config(array(
            'access_token' => $this->getTestAccessToken(),
            'custom_truncation' => CustomTruncation::class
        ));
        $this->truncate = new Truncation($config);
        
        $data = new EncodedPayload(array(
            "data" => array(
                "body" => array(
                    "message" => array(
                        "body" => array(
                            "value" => str_repeat('A', 1000 * 1000)
                        )
                    )
                )
            )
        ));
        $data->encode();
        
        $result = $this->truncate->truncate($data);
        
        $this->assertStringContainsString('Custom truncation test string', $result);
    }

    #[DataProvider('truncateProvider')]
    public function testTruncateNoPerformance($data): void
    {
        $data = new EncodedPayload($data);
        $data->encode();
        
        $result = $this->truncate->truncate($data);
        
        $size = strlen(json_encode($result));
        
        $this->assertTrue(
            $size <= Truncation::MAX_PAYLOAD_SIZE,
            "Truncation failed. Payload size exceeds MAX_PAYLOAD_SIZE."
        );
    }
    
    public static function truncateProvider(): array
    {
        $stringsTest = new StringsStrategyTest("StringsStrategyTest");
        $framesTest = new FramesStrategyTest("FramesStrategyTest");

        $framesTestData = $framesTest::executeProvider();
        
        // Fill up frames with data to go over the allowed payload size limit
        $frames = &$framesTestData['truncate middle using trace key'][0]['data']['body']['trace']['frames'];
        $stringValue = str_repeat('A', 1024 * 10);
        foreach ($frames as $key => $data) {
            $frames[$key] = $stringValue;
        }

        $frames_body = &$framesTestData['truncate middle using trace_chain key'][0]['data']['body'];
        $frames = $frames_body['trace_chain'][0]['frames'];
        foreach ($frames as $key => $data) {
            $frames[$key] = $stringValue;
        }

        $data = array_merge(
            $stringsTest::executeTruncateNothingProvider(),
            $stringsTest::executeArrayProvider(),
            $framesTestData
        );
        
        return array_map(static fn (array $row): array => [$row[0]], $data);
    }
}
