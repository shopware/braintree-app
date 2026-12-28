<?php declare(strict_types=1);

namespace Swag\Braintree\Tests\Unit\Framework\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Swag\Braintree\Framework\Request\StorefrontRequestSubscriber;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

#[CoversClass(StorefrontRequestSubscriber::class)]
class StorefrontRequestSubscriberTest extends TestCase
{
    public function testSubscribedEvents(): void
    {
        static::assertSame([KernelEvents::REQUEST => 'onRequest'], StorefrontRequestSubscriber::getSubscribedEvents());
    }

    #[DataProvider('storefrontRoutes')]
    #[DoesNotPerformAssertions]
    public function testAllowsStorefrontRoutes(string $route): void
    {
        $this->dispatch($route, 'shop-id');
    }

    #[DoesNotPerformAssertions]
    public function testIgnoresOtherRequests(): void
    {
        $this->dispatch('entity.shop.get');
    }

    #[DoesNotPerformAssertions]
    public function testIgnoresSubRequests(): void
    {
        $this->dispatch(null, 'shop-id', HttpKernelInterface::SUB_REQUEST);
    }

    #[DataProvider('otherRoutes')]
    public function testDeniesOtherRoutes(?string $route, string $shopId): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        $this->dispatch($route, $shopId);
    }

    public static function storefrontRoutes(): \Generator
    {
        yield ['braintree.client.config'];
        yield ['braintree.client.token'];
    }

    public static function otherRoutes(): \Generator
    {
        yield 'admin api' => ['entity.shop.get', 'shop-id'];
        yield 'lifecycle' => ['shopware_app_lifecycle_delete', 'shop-id'];
        yield 'unknown route' => [null, 'shop-id'];
        yield 'empty header' => ['entity.shop.get', ''];
    }

    private function dispatch(?string $route, ?string $shopId = null, int $requestType = HttpKernelInterface::MAIN_REQUEST): void
    {
        $request = new Request(attributes: ['_route' => $route]);

        if ($shopId !== null) {
            $request->headers->set('shopware-app-shop-id', $shopId);
        }

        (new StorefrontRequestSubscriber())->onRequest(new RequestEvent(
            static::createStub(HttpKernelInterface::class),
            $request,
            $requestType,
        ));
    }
}
