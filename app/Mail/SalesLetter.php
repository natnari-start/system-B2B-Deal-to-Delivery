<?php

namespace App\Mail;

use App\Models\Email;
use App\Models\User;
use App\Services\Email\SalesMail;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Storage;

/** อีเมลถึงลูกค้า ตอบกลับเข้ากล่องของเซลส์ มีวิธีไม่รับการติดต่อทุกฉบับ */
class SalesLetter extends Mailable
{
    public function __construct(public Email $email, public User $by, public string $foot) {}

    public function build(): static
    {
        $this->subject($this->email->subject)->from(setting('mail.from'), $this->by->name.' ('.setting('org.name', config('dealone.name')).')')->replyTo($this->by->email, $this->by->name)
            ->view('mail.sales')->text('mail.sales-text');
        foreach ($this->email->items as $i) {
            if ($i->kind === 'ready' && $i->file_path) {
                $this->attachData((string) Storage::disk('local')->get($i->file_path), $i->label, ['mime' => $i->file_mime]);
            }
        }
        $link = SalesMail::stopLink($this->email);

        return $this->withSymfonyMessage(function ($m) use ($link) {
            $m->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$link.'>');
            $m->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        });
    }
}
