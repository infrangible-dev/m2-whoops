<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Controller\Fatal;

use Infrangible\Whoops\Controller\ErrorTrigger;

/**
 * Causes a fatal error in developer mode by exceeding a time limit of one second.
 */
class Index extends ErrorTrigger
{
    /**
     * Runs until the time limit ends the request with a fatal error.
     *
     * @return void
     */
    protected function causeError(): void
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- the time limit causes the fatal error
        set_time_limit(1);

        // the time limit counts the time the processor works, so the loop calculates instead of waiting
        $value = 0.0;

        // the value approaches the golden ratio, so only the time limit ends the loop
        while ($value < PHP_FLOAT_MAX) {
            $value = sqrt($value + 1);
        }
    }
}
