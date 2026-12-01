<?php

namespace Tests\Unit;

use App\Services\Draw;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DrawTest extends TestCase
{
    public static function sizes(): array
    {
        return array_map(fn (int $size) => [$size], [...range(3, 40), 101]);
    }

    #[DataProvider('sizes')]
    public function test_draw_01_bijection_without_self_or_reciprocal_pairs(int $size): void
    {
        for ($round = 0; $round < 100; $round++) {
            $ids = array_map(fn (int $id) => $id * 7 + 100, range(1, $size));
            shuffle($ids);
            $result = (new Draw)->assign($ids);
            $givers = array_keys($result);
            $receivers = array_values($result);
            sort($ids);
            sort($givers);
            sort($receivers);
            self::assertCount($size, $result);
            self::assertSame($ids, $givers);
            self::assertSame($ids, $receivers);
            foreach ($result as $giver => $receiver) {
                self::assertNotSame($giver, $receiver);
                self::assertNotSame($giver, $result[$receiver]);
            }
            $visited = [];
            $current = $ids[0];
            for ($step = 0; $step < $size; $step++) {
                self::assertArrayNotHasKey($current, $visited);
                $visited[$current] = true;
                $current = $result[$current];
            }
            self::assertSame($ids[0], $current);
            self::assertCount($size, $visited);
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
