<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Controller\Memory;

use Infrangible\Whoops\Controller\ErrorTrigger;

/**
 * Causes a fatal error in developer mode by using more memory than allowed.
 */
class Index extends ErrorTrigger
{
    /**
     * Lowers the memory limit and uses memory until the limit ends the request with a fatal error.
     *
     * @return void
     */
    protected function causeError(): void
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- a low memory limit causes the fatal error quickly
        ini_set('memory_limit', (string)(memory_get_usage() + 32 * 1024 * 1024));

        $text = '';

        // the memory limit ends the request long before the text reaches this length
        while (strlen($text) < PHP_INT_MAX) {
            $text .= str_repeat('x', 1024 * 1024);
        }
    }
}
