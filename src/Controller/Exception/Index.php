<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Controller\Exception;

use Infrangible\Whoops\Controller\ErrorTrigger;
use RuntimeException;

/**
 * Throws an exception in developer mode.
 */
class Index extends ErrorTrigger
{
    /**
     * Throws an exception.
     *
     * @return never
     * @throws RuntimeException
     */
    protected function causeError(): never
    {
        throw new RuntimeException('Some exception occurred');
    }
}
