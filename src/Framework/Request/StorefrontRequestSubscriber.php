<?php declare(strict_types=1);

namespace Swag\Braintree\Framework\Request;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

class StorefrontRequestSubscriber implements EventSubscriberInterface
{
    private const SHOP_ID_HEADER = 'shopware-app-shop-id';

    private const STOREFRONT_ROUTES = [
        'braintree.client.config',
        'braintree.client.token',
    ];

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => 'onRequest'];
    }

    public function onRequest(RequestEvent $event): void
    {
        // The error page is rendered in a sub request with the same headers
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!$request->headers->has(self::SHOP_ID_HEADER)) {
            return;
        }

        if (\in_array($request->attributes->get('_route'), self::STOREFRONT_ROUTES, true)) {
            return;
        }

        throw new AccessDeniedHttpException();
    }
}
