<?php

declare(strict_types=1);

namespace App\Reference;

use App\Security\Scope\DataScope;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Referentiel adosse a la configuration.
 *
 * Provisoire, comme ConfigUserProvider : sera remplace par un referentiel
 * Doctrine une fois le SGBD applicatif choisi.
 */
final class ConfigReferenceCatalog implements ReferenceCatalogInterface
{
    /** @var array<string, Agency>|null */
    private ?array $agencies = null;

    /** @var array<string, Service>|null */
    private ?array $services = null;

    /**
     * @param list<array{code: string, label: string}> $agencyConfig
     * @param list<array{code: string, label: string}> $serviceConfig
     */
    public function __construct(
        #[Autowire('%app.agencies%')]
        private readonly array $agencyConfig,
        #[Autowire('%app.services%')]
        private readonly array $serviceConfig,
    ) {
    }

    /**
     * @return list<Agency>
     */
    public function agencies(): array
    {
        return array_values($this->indexedAgencies());
    }

    /**
     * @return list<Service>
     */
    public function services(): array
    {
        return array_values($this->indexedServices());
    }

    public function findAgency(string $code): ?Agency
    {
        return $this->indexedAgencies()[strtoupper($code)] ?? null;
    }

    public function findService(string $code): ?Service
    {
        return $this->indexedServices()[strtoupper($code)] ?? null;
    }

    /**
     * @return list<Agency>
     */
    public function agenciesWithin(DataScope $scope): array
    {
        return array_values(array_filter(
            $this->agencies(),
            static fn (Agency $agency): bool => $scope->allowsAgency($agency->code),
        ));
    }

    /**
     * @return list<Service>
     */
    public function servicesWithin(DataScope $scope): array
    {
        return array_values(array_filter(
            $this->services(),
            static fn (Service $service): bool => $scope->allowsService($service->code),
        ));
    }

    /**
     * @return array<string, Agency>
     */
    private function indexedAgencies(): array
    {
        if (null !== $this->agencies) {
            return $this->agencies;
        }

        $agencies = [];

        foreach ($this->agencyConfig as $entry) {
            $code = strtoupper($entry['code']);
            $agencies[$code] = new Agency($code, $entry['label']);
        }

        return $this->agencies = $agencies;
    }

    /**
     * @return array<string, Service>
     */
    private function indexedServices(): array
    {
        if (null !== $this->services) {
            return $this->services;
        }

        $services = [];

        foreach ($this->serviceConfig as $entry) {
            $code = strtoupper($entry['code']);
            $services[$code] = new Service($code, $entry['label']);
        }

        return $this->services = $services;
    }
}
