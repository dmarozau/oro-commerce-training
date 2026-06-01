<?php

declare(strict_types=1);

namespace OroTraining\Bundle\PriceDisplayFormatBundle\Formatter;

use Oro\Bundle\FrontendBundle\Request\FrontendHelper;
use Oro\Bundle\LocaleBundle\Formatter\Factory\IntlNumberFormatterFactory;
use Oro\Bundle\LocaleBundle\Formatter\NumberFormatter;
use Oro\Bundle\LocaleBundle\Model\LocaleSettings;

class CustomNumberFormatter extends NumberFormatter
{
    private FrontendHelper $frontendHelper;

    public function __construct(
        LocaleSettings $localeSettings,
        IntlNumberFormatterFactory $intlNumberFormatterFactory,
        FrontendHelper $frontendHelper
    ) {
        parent::__construct($localeSettings, $intlNumberFormatterFactory);
        $this->frontendHelper = $frontendHelper;
    }

    /**
     * {@inheritdoc}
     *
     * On FrontStore: transforms "$15.99" → "15,99$"
     * (comma as decimal separator, currency symbol appended at the end).
     * On admin panel: returns the default formatted value unchanged.
     */
    public function formatCurrency(
        $value,
        $currencyCode = null,
        array $attributes = [],
        array $textAttributes = [],
        array $symbols = [],
        $locale = null
    ): string {
        if (!$this->frontendHelper->isFrontendRequest()) {
            return parent::formatCurrency($value, $currencyCode, $attributes, $textAttributes, $symbols, $locale);
        }

        $locale ??= $this->localeSettings->getLocale();
        $currencyCode ??= $this->localeSettings->getCurrency();

        $symbols[\NumberFormatter::MONETARY_SEPARATOR_SYMBOL] = ',';
        $symbols[\NumberFormatter::MONETARY_GROUPING_SEPARATOR_SYMBOL] = '.';

        $formatted = parent::formatCurrency($value, $currencyCode, $attributes, $textAttributes, $symbols, $locale);

        if ($this->isCurrencySymbolPrepend($currencyCode, $locale)) {
            $prefix = $this
                ->getFormatter($locale . '@currency=' . $currencyCode, \NumberFormatter::CURRENCY, $attributes, $textAttributes, $symbols)
                ->getTextAttribute(\NumberFormatter::POSITIVE_PREFIX);
            $formatted = substr($formatted, strlen($prefix)) . trim($prefix);
        }

        return $formatted;
    }
}
