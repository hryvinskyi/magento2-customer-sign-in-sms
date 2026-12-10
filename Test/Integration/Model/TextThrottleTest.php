<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Integration\Model;

use Hryvinskyi\CustomerSignInSms\Model\TextThrottle;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Laminas\Stdlib\ParametersInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Request;
use PHPUnit\Framework\TestCase;

/**
 * The twenty texts a client may have within an hour are counted by the visitor's address the store's proxy header
 * names, never by the X-Forwarded-For header the visitor writes
 */
#[AppArea('frontend')]
class TextThrottleTest extends TestCase
{
    private const SERVER_VALUES = ['HTTP_X_VISITOR_ADDRESS', 'HTTP_X_FORWARDED_FOR'];
    private const VISITOR = '203.0.113.77';

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->service(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        foreach (self::SERVER_VALUES as $name) {
            $this->server()->offsetUnset($name);
        }
        $this->service(RemoteAddress::class)->_resetState();
        $this->service(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
    }

    #[Config('web/client_address/trusted_header', 'X-Visitor-Address')]
    public function testAVisitorWritingANewForwardedForEachTimeMeetsTheLimitWhileAnotherVisitorDoesNot(): void
    {
        $throttle = $this->service(TextThrottle::class);
        $allowed = [];
        for ($text = 1; $text <= 21; $text++) {
            $this->requestFrom(self::VISITOR, '198.51.100.' . $text);
            $allowed[] = $throttle->allow($text);
        }
        $this->requestFrom('192.0.2.10', '198.51.100.22');
        $allowed[] = $throttle->allow(22);

        self::assertSame([...array_fill(0, 20, true), false, true], $allowed);
    }

    /**
     * Make the current request one the store's proxy passed on for a visitor
     *
     * The proxy sets the header the store names to the visitor's address; the X-Forwarded-For header is whatever the
     * visitor wrote. Magento resolves the address of each request anew, as a new process would.
     *
     * @param string $visitor
     * @param string $forwardedFor
     * @return void
     */
    private function requestFrom(string $visitor, string $forwardedFor): void
    {
        $this->server()->set('HTTP_X_VISITOR_ADDRESS', $visitor);
        $this->server()->set('HTTP_X_FORWARDED_FOR', $forwardedFor);
        $this->service(RemoteAddress::class)->_resetState();
    }

    /**
     * The server values of the test application's request
     *
     * @return ParametersInterface<string, mixed>
     */
    private function server(): ParametersInterface
    {
        $request = $this->service(RequestInterface::class);
        if (!$request instanceof Request) {
            throw new \LogicException('The test application has no test request.');
        }
        $server = $request->getServer();
        if (!$server instanceof ParametersInterface) {
            throw new \LogicException('The test request has no server parameters.');
        }

        return $server;
    }

    /**
     * The shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function service(string $type): object
    {
        $object = Bootstrap::getObjectManager()->get($type);
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }
}
