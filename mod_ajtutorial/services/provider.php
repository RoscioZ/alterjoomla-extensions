<?php
/**
 * @package     AJ.Module
 * @subpackage  mod_ajtutorial
 * @copyright   (C) 2026 AJ. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use AJ\Module\Ajtutorial\Site\Dispatcher\Dispatcher;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Dispatcher\DispatcherInterface;
use Joomla\CMS\Dispatcher\ModuleDispatcherFactoryInterface;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Input\Input;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            ModuleDispatcherFactoryInterface::class,
            static function (Container $container): ModuleDispatcherFactoryInterface {
                return new class ($container->get(DatabaseInterface::class)) implements ModuleDispatcherFactoryInterface {
                    public function __construct(private DatabaseInterface $db)
                    {
                    }

                    public function createDispatcher(
                        \stdClass $module,
                        CMSApplicationInterface $application,
                        ?Input $input = null
                    ): DispatcherInterface {
                        $dispatcher = new Dispatcher($module, $application, $input ?? $application->getInput());
                        $dispatcher->setDatabase($this->db);

                        return $dispatcher;
                    }
                };
            }
        );

        $container->registerServiceProvider(new Module());
    }
};
