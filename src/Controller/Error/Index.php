<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Controller\Error;

use Infrangible\Whoops\Controller\ErrorTrigger;

/**
 * Causes a PHP warning in developer mode, which the error handler of Magento turns into an exception.
 */
class Index extends ErrorTrigger
{
    /**
     * Causes a PHP warning.
     *
     * @return void
     */
    protected function causeError(): void
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- causes the warning on purpose
        trigger_error('Some warning occurred', E_USER_WARNING);
    }
}
