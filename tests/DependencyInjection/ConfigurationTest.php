<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Tests\DependencyInjection;

use PcComponentes\Apixception\Core\Transformer\NoSerializableTransformer;
use PcComponentes\Apixception\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    #[Test]
    public function given_no_rules_when_processing_configuration_then_return_an_empty_list(): void
    {
        $this->assertSame([], (new Processor())->processConfiguration(new Configuration(), []));
    }

    #[Test]
    public function given_rules_at_http_status_limits_when_processing_configuration_then_accept_both(): void
    {
        $rules = [
            ['exception' => \LogicException::class, 'transformer' => NoSerializableTransformer::class, 'http_code' => 100],
            ['exception' => \Throwable::class, 'transformer' => NoSerializableTransformer::class, 'http_code' => 599],
        ];

        $this->assertSame($rules, (new Processor())->processConfiguration(new Configuration(), [$rules]));
    }

    #[Test]
    #[DataProvider('invalidRules')]
    public function given_invalid_rule_when_processing_configuration_then_reject_the_invalid_field(
        array $rule,
        string $field,
    ): void {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($field);

        (new Processor())->processConfiguration(new Configuration(), [[$rule]]);
    }

    public static function invalidRules(): iterable
    {
        $rule = [
            'exception' => \RuntimeException::class,
            'transformer' => NoSerializableTransformer::class,
            'http_code' => 500,
        ];

        foreach (\array_keys($rule) as $field) {
            yield "missing $field" => [\array_diff_key($rule, [$field => true]), $field];
        }

        yield 'empty exception' => [['exception' => ''] + $rule, 'exception'];
        yield 'empty transformer' => [['transformer' => ''] + $rule, 'transformer'];
        yield 'HTTP code below the minimum' => [['http_code' => 99] + $rule, 'http_code'];
        yield 'HTTP code above the maximum' => [['http_code' => 600] + $rule, 'http_code'];
        yield 'non-integer HTTP code' => [['http_code' => '500'] + $rule, 'http_code'];
    }
}
