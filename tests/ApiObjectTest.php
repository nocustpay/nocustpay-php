<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use LogicException;
use NoCustPay\ApiObject;
use PHPUnit\Framework\TestCase;

final class ApiObjectTest extends TestCase
{
    public function test_get_reads_dot_paths_with_a_default(): void
    {
        $object = ApiObject::fromArray(['kpis' => ['volume' => ['current' => '10.00']], 'series' => [['bucket' => '2026-10-01']]]);

        self::assertSame('10.00', $object->get('kpis.volume.current'));
        self::assertSame('2026-10-01', $object->get('series.0.bucket'));
        self::assertNull($object->get('kpis.volume.previous'));
        self::assertSame('x', $object->get('kpis.volume.current.deeper', 'x'));
    }

    public function test_array_access_reads_top_level_keys(): void
    {
        $object = ApiObject::fromArray(['a' => 1, 'b' => null]);

        self::assertTrue(isset($object['a']));
        self::assertFalse(isset($object['b']));
        self::assertSame(1, $object['a']);
        self::assertNull($object['missing']);
        self::assertSame(['a' => 1, 'b' => null], $object->toArray());
    }

    public function test_writing_throws(): void
    {
        $object = ApiObject::fromArray(['a' => 1]);

        $this->expectException(LogicException::class);

        $object['a'] = 2;
    }

    public function test_unsetting_throws(): void
    {
        $object = ApiObject::fromArray(['a' => 1]);

        $this->expectException(LogicException::class);

        unset($object['a']);
    }
}
