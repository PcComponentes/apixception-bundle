<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Tests\Core\Transformer;

final class SerializableExceptionTested extends \RuntimeException implements \JsonSerializable
{
    public function jsonSerialize(): array
    {
        return ['code' => $this->getCode()];
    }
}
