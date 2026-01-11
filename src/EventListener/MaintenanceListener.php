<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class MaintenanceListener {
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private ParameterBagInterface $params
    ) {}

    #[AsEventListener]
    public function onMaintenance(RequestEvent $event): void {
        $maintenanceMode = $this->params->get('app.maintenance_mode');
        $request = $event->getRequest();
        $currentRoute = $request->attributes->get('_route');

        if ($maintenanceMode && $currentRoute !== 'maintenance') {
            $event->setResponse(
                new RedirectResponse($this->urlGenerator->generate('maintenance'))
            );
        }

        if (!$maintenanceMode && $currentRoute === 'maintenance') {
            $event->setResponse(
                new RedirectResponse($this->urlGenerator->generate('myavatar'))
            );
        }
    }

}