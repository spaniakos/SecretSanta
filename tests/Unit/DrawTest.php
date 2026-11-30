<?php

namespace Tests\Unit;

use App\Services\Draw;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DrawTest extends TestCase
{
    public static function sizes(): array
    {
        return [[3], [4], [5], [12], [101]];
    }

    #[DataProvider('sizes')]
    public function test_draw_01_bijection_without_self_or_reciprocal_pairs(int $size): void
    {
        $ids = range(1, $size);
        $result = (new Draw)->assign($ids);
        $givers = array_keys($result);
        $receivers = array_values($result);
        sort($givers);
        sort($receivers);
        self::assertSame($ids, $givers);
        self::assertSame($ids, $receivers);
        foreach ($result as $giver => $receiver) {
            self::assertNotSame($giver, $receiver);
            self::assertNotSame($giver, $result[$receiver]);
        }
    }

    public function test_grp_04_rejects_too_few(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Draw)->assign([1, 2]);
    }

    public function test_grp_02_rejects_duplicates(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Draw)->assign([1, 2, 2, 3]);
    }
}
