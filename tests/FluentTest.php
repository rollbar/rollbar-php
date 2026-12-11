<?php

namespace Rollbar;

use Rollbar\Payload\Level;

class FluentTest extends BaseRollbarTest
{

    public function testFluent(): void
    {
        if (!class_exists('Fluent\Logger\FluentLogger')) {
            $this->markTestSkipped(
                'Suggested package fluent/logger not installed, skip FluentTest'
            );
        }
        
        $socket = socket_create_listen(null);
        socket_getsockname($socket, $address, $port);

        Rollbar::init(array(
            'access_token' => $this->getTestAccessToken(),
            'environment' => 'testing'
        ), false, false, false);
        $logger = Rollbar::scope(array(
            'batched' => false,
            'fluent_host' => $address,
            'fluent_port' => $port,
            'handler' => 'fluent'
        ));
        $this->assertEquals(200, $logger->report(Level::INFO, 'this is a test', array())->getStatus());

        socket_close($socket);
    }
}
