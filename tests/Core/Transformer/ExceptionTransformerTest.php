<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Tests\Core\Transformer;

use PcComponentes\Apixception\Core\Transformer\JsonSerializableTransformer;
use PcComponentes\Apixception\Core\Transformer\NoSerializableTransformer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExceptionTransformerTest extends TestCase
{
    #[Test]
    public function given_plain_exception_when_transforming_then_return_its_class_and_message(): void
    {
        $exception = new \LogicException('Invalid operation');

        $this->assertSame(
            ['exception' => \LogicException::class, 'message' => 'Invalid operation'],
            (new NoSerializableTransformer())->transform($exception),
        );
    }

    #[Test]
    public function given_serializable_exception_when_transforming_then_return_message_and_original_exception(): void
    {
        $exception = new SerializableExceptionTested('Invalid operation', 42);

        $this->assertSame(
            ['message' => 'Invalid operation', 'data' => $exception],
            (new JsonSerializableTransformer())->transform($exception),
        );
    }

    #[Test]
    public function given_plain_exception_when_using_serializable_transformer_then_reject_it(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new JsonSerializableTransformer())->transform(new \LogicException());
    }
}
