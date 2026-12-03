<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInSms\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInSms\Model\CodeTexter;
use Hryvinskyi\CustomerSignInSms\Model\PhoneSetup;
use Hryvinskyi\CustomerSignInSms\Model\PhoneWriterFactoryInterface;
use Hryvinskyi\CustomerSignInSms\Model\SecondStepTexts;
use Hryvinskyi\CustomerSignInSms\Model\SmsMethod;
use Hryvinskyi\CustomerSignInSms\Model\TextThrottle;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Hryvinskyi\RateLimit\Model\RuleRateLimiter;
use Hryvinskyi\Sms\Model\SmsSender;
use Hryvinskyi\Sms\Model\Transport\LogTransport;
use Hryvinskyi\Sms\Model\TransportPool;
use Laminas\Http\Header\HeaderInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * One browser on the storefront across several requests, with a recording text message transport in the transport
 * pool and fresh text message allowances
 *
 * Each request after the first starts from an empty request and response, as the browser's next request does, while
 * the session goes on. A new request has verified no password and shows no message of the one before.
 *
 * The services that hold the transport pool or the rate limiter, directly or through another of them, are shared by
 * the whole process: they are dropped when the test pool goes in and again when it goes out, so each is built again
 * from what the test put in place.
 */
abstract class StorefrontTestCase extends AbstractController
{
    /**
     * The password the customer data fixture gives every customer
     */
    protected const PASSWORD = 'password';

    /**
     * The number the tests add, as typed and in E.164, and as the customer sees it
     */
    protected const PHONE_TYPED = '+45 12 34 56 78';
    protected const PHONE = '+4512345678';
    protected const PHONE_MASKED = '+45 •••• 5678';

    /**
     * Services that hold the transport pool or the rate limiter
     */
    private const TEXTING_SERVICES = [
        SmsSender::class,
        RuleRateLimiter::class,
        TextThrottle::class,
        CodeTexter::class,
        PhoneSetup::class,
        SecondStepTexts::class,
    ];

    /**
     * @var RecordingTransport
     */
    protected RecordingTransport $transport;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanAllowances();
        $this->transport = new RecordingTransport();
        $objects = self::objects();
        $this->forgetTextingServices();
        $objects->addSharedInstance(
            $objects->create(TransportPool::class, ['transports' => [
                'log' => $objects->get(LogTransport::class),
                'recording' => $this->transport,
            ]]),
            TransportPool::class
        );
        self::service(PasswordCheckRegistry::class)->_resetState();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        self::service(SignInFlowInterface::class)->cancelPending();
        $this->session()->logout();
        self::service(PasswordCheckRegistry::class)->_resetState();
        self::service(ManagerInterface::class)->getMessages(true);
        $this->forgetTextingServices();
        self::objects()->removeSharedInstance(TransportPool::class);
        $this->cleanAllowances();
        parent::tearDown();
    }

    /**
     * Drop the shared services that hold the transport pool or the rate limiter, so each is built again
     *
     * @return void
     */
    protected function forgetTextingServices(): void
    {
        foreach (self::TEXTING_SERVICES as $service) {
            self::objects()->removeSharedInstance($service);
        }
    }

    /**
     * Give a customer the test phone number as a second step, the way confirming its texted code does
     *
     * @param int $customerId
     * @return int The id of the phone's factor
     */
    protected function addPhone(int $customerId): int
    {
        return self::service(FactorEnrolmentInterface::class)->enrol(
            $customerId,
            SmsMethod::CODE,
            self::PHONE_MASKED,
            self::service(PhoneWriterFactoryInterface::class)->create(self::PHONE)
        )->getFactor()->getFactorId();
    }

    /**
     * The labels of a customer's factors of the text message method
     *
     * @param int $customerId
     * @return list<string>
     */
    protected function phoneLabels(int $customerId): array
    {
        $labels = [];
        foreach (self::service(CustomerFactorsInterface::class)->listFor($customerId) as $factor) {
            if ($factor->getMethodCode() === SmsMethod::CODE) {
                $labels[] = $factor->getLabel();
            }
        }

        return $labels;
    }

    /**
     * The subjects of the verification codes issued for a purpose
     *
     * @param string $purpose
     * @param bool $liveOnly Only codes not yet used, replaced or invalidated
     * @return list<string>
     */
    protected function codeSubjects(string $purpose, bool $liveOnly = false): array
    {
        $resource = self::service(ResourceConnection::class);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('hryvinskyi_verification_code'), ['subject'])
            ->where('purpose = ?', $purpose);
        if ($liveOnly) {
            $select->where('consumed_at IS NULL');
        }

        return array_values(array_map(self::text(...), $connection->fetchCol($select)));
    }

    /**
     * Every subject a verification code was issued for, whatever its purpose
     *
     * @return list<string>
     */
    protected function allCodeSubjects(): array
    {
        $resource = self::service(ResourceConnection::class);
        $connection = $resource->getConnection();

        return array_values(array_map(self::text(...), $connection->fetchCol(
            $connection->select()->from($resource->getTableName('hryvinskyi_verification_code'), ['subject'])
        )));
    }

    /**
     * Post the storefront's sign-in form
     *
     * @param string $email
     * @return void
     */
    protected function signInWithPassword(string $email): void
    {
        $this->post('customer/account/loginPost', ['login' => ['username' => $email, 'password' => self::PASSWORD]]);
    }

    /**
     * Dispatch a storefront GET
     *
     * @param string $uri
     * @return void
     */
    protected function get(string $uri): void
    {
        $this->httpRequest()->setMethod(HttpRequest::METHOD_GET);
        $this->dispatch($uri);
    }

    /**
     * Dispatch a storefront form POST; without a form_key of its own it carries the session's
     *
     * @param string $uri
     * @param array<string, mixed> $fields
     * @return void
     */
    protected function post(string $uri, array $fields = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * Start the browser's next request: an empty request and response, in the same session
     *
     * The framework's reset of a request keeps the path the request first resolved, so the next dispatch would route
     * the previous address; a new request has none.
     *
     * @return void
     */
    protected function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $request->setContent('');
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        self::service(PasswordCheckRegistry::class)->_resetState();
        self::service(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE['mage-messages']);
    }

    /**
     * The address the response redirects to, or an empty string
     *
     * @return string
     */
    protected function location(): string
    {
        $header = $this->httpResponse()->getHeader('Location');

        return $this->httpResponse()->isRedirect() && $header instanceof HeaderInterface
            ? $header->getFieldValue()
            : '';
    }

    /**
     * The body of the response
     *
     * @return string
     */
    protected function body(): string
    {
        return $this->httpResponse()->getBody();
    }

    /**
     * Texts of the messages of a type the visitor is shown next
     *
     * A storefront redirect moves the session's messages into the messages cookie, so both are read.
     *
     * @param string $type
     * @return list<string>
     */
    protected function messages(string $type): array
    {
        return array_values(array_map(
            static fn (mixed $message): string => is_scalar($message) || $message instanceof \Stringable
                ? (string)$message
                : '',
            array_merge($this->getSessionMessages($type), $this->getCookieMessages($type))
        ));
    }

    /**
     * The id of the customer signed in to the session, or null
     *
     * @return int|null
     */
    protected function signedInCustomerId(): ?int
    {
        $id = $this->session()->getCustomerId();

        return $this->session()->isLoggedIn() && is_numeric($id) ? (int)$id : null;
    }

    /**
     * Assert that the page the response rendered is one the full-page cache never stores
     *
     * @return void
     */
    protected function assertNotStoredByThePageCache(): void
    {
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertFalse(self::service(LayoutInterface::class)->isCacheable());
    }

    /**
     * @return Session
     */
    protected function session(): Session
    {
        return self::service(Session::class);
    }

    /**
     * The id of a customer a data fixture made
     *
     * @param string $name
     * @return int
     */
    protected static function fixtureId(string $name): int
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        $id = $entity instanceof AbstractModel ? $entity->getId() : null;
        if (!is_numeric($id)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no entity with an id.', $name));
        }

        return (int)$id;
    }

    /**
     * The e-mail address of a customer a data fixture made
     *
     * @param string $name
     * @return string
     */
    protected static function fixtureEmail(string $name): string
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        $email = $entity instanceof AbstractModel ? $entity->getData('email') : null;
        if (!is_string($email)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no customer with an e-mail.', $name));
        }

        return $email;
    }

    /**
     * The shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    protected static function service(string $type): object
    {
        $object = self::objects()->get($type);
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }

    /**
     * A database value as text
     *
     * @param mixed $value
     * @return string
     */
    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * Forget every text message allowance counted so far
     *
     * @return void
     */
    private function cleanAllowances(): void
    {
        self::service(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
    }

    /**
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }

    /**
     * @return ObjectManager
     */
    private static function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objects;
    }
}
