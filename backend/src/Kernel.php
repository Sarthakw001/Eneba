<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function __construct(string $environment, bool $debug)
    {
        // All dates are stored and compared in UTC (the database session uses UTC too, see doctrine.yaml).
        date_default_timezone_set('UTC');
        parent::__construct($environment, $debug);
    }
}
