<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\PartnerContact;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PartnerContactNotification extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * 파트너 문의 인스턴스
     */
    public PartnerContact $partnerContact;

    /**
     * 생성자
     */
    public function __construct(PartnerContact $partnerContact)
    {
        $this->partnerContact = $partnerContact;
    }

    /**
     * 이메일 봉투를 가져옵니다.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[JOOP] 새로운 파트너 문의가 접수되었습니다.',
        );
    }

    /**
     * 이메일 내용을 가져옵니다.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.partner-contact-notification',
        );
    }

    /**
     * 이메일에 첨부할 첨부 파일을 가져옵니다.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
} 