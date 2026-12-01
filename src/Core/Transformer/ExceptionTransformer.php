<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Core\Transformer;

abstract class ExceptionTransformer
{
    final public function __construct()
    {
        // Disabled constructor
    }

    abstract public function transform(\Throwable $exception): array;
}
