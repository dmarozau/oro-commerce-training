<?php

declare(strict_types=1);

namespace OroTraining\Bundle\CustomerGroupProgressionBundle\DependencyInjection;

use Oro\Bundle\ConfigBundle\DependencyInjection\SettingsBuilder;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

class OroTrainingCustomerGroupProgressionExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        // processConfiguration registers the SettingsBuilder-defined keys into
        // the container so that ProcessorDecorator can validate system_configuration.yml fields.
        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->prependExtensionConfig($this->getAlias(), SettingsBuilder::getSettings($config));

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yml');
    }
}
