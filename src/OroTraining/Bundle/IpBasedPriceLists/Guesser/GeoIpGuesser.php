<?php

declare(strict_types=1);

namespace OroTraining\Bundle\IpBasedPriceLists\Guesser;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;

class GeoIpGuesser
{
    private const COUNTRY_US = 'US';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Reader $reader
    ) {
    }

    public function isUS(): bool
    {
        return $this->getCountryCode() === self::COUNTRY_US;
    }

    public function isAbroad(): bool
    {
        return $this->getCountryCode() !== self::COUNTRY_US;
    }

    public function getCountryCode(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return null;
        }
        $ip = $request->getClientIp();

        if (!$ip) {
            return null;
        }

        try {
            $record = $this->reader->country($ip);

            return $record->country->isoCode;
        } catch (AddressNotFoundException $e) {
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getReader(): Reader
    {
        if ($this->reader === null) {
            $path = $this->dbPath;
            if (!str_starts_with($path, '/')) {
                $path = dirname(__DIR__, 5) . '/' . ltrim($path, '/');
            }
            $this->reader = new Reader($path);
        }
        return $this->reader;
    }
}
