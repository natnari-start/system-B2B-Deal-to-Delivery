<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** จดหมายแบบเดียวของทั้งระบบ: หัวเรื่อง ข้อความ และปุ่ม 1 ปุ่ม */
class Letter extends Mailable
{
    /** @param array<int, string> $lines */
    public function __construct(public string $title, public array $lines, public ?string $button = null, public ?string $link = null, public string $foot = '') {}

    public function build(): static
    {
        return $this->subject($this->title)->view('mail.letter')->text('mail.letter-text');
    }
}
