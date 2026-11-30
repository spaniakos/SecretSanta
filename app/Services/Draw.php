<?php

namespace App\Services;

use InvalidArgumentException;

final class Draw
{
    /** @param list<int> $participants
     * @return array<int, int>
     */
    public function assign(array $participants): array
    {
        if (count($participants) < 3 || count(array_unique($participants)) !== count($participants)) {
            throw new InvalidArgumentException('At least three unique participants are required.');
        }

        $ids = array_values($participants);
        for ($i = count($ids) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }

        $assignments = [];
        foreach ($ids as $i => $id) {
            $assignments[$id] = $ids[($i + 1) % count($ids)];
        }

        return $assignments;
    }
}
