<?php

namespace App\Services\Ai;

/** ใช้ผลไม่ได้แต่เสียเงินไปแล้ว ต้องนับในเพดานด้วย */
class AiSpent extends AiFailed
{
    /** @param array{in: int, out: int, cost: int} $spent */
    public function __construct(string $message, public array $spent)
    {
        parent::__construct($message);
    }
}
