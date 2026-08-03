<?php
/**
 * SendEmailJob - Job لإرسال بريد إلكتروني عبر Queue
 *
 * @package App\Jobs
 */

namespace App\Jobs;

use ZFast\System\Queue\Job;

class SendEmailJob extends Job
{
    public function handle(array $data): void
    {
        $mailer = new \ZFast\System\Mail\Mailer(
            $data['from_email'] ?? '',
            $data['from_name'] ?? ''
        );

        if (isset($data['reply_to'])) {
            $mailer->replyTo($data['reply_to']);
        }

        if (isset($data['html']) && !$data['html']) {
            $mailer->html(false);
        }

        if (isset($data['template'])) {
            $mailer->sendTemplate(
                $data['to'],
                $data['subject'],
                $data['template'],
                $data['template_data'] ?? []
            );
        } else {
            $mailer->send(
                $data['to'],
                $data['subject'],
                $data['body'] ?? ''
            );
        }
    }
}
