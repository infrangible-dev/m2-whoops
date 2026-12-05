<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Controller\Throwable;

use Error;
use Infrangible\Whoops\Controller\ErrorTrigger;

/**
 * Throws an error, a throwable that is no exception, in developer mode.
 */
class Index extends ErrorTrigger
{
    /**
     * Throws an error.
     *
     * @return never
     * @throws Error
     */
    protected function causeError(): never
    {
        throw new Error('Some error occurred');
    }
}
