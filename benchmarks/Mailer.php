<?php
declare(strict_types=1);

use Cake\Mailer\Mailer;
use Cake\Mailer\Message;
use CakeBench\Suite;

return function (Suite $suite): void {
    $suite->add('Message: build text + HTML body', fn(): Closure => function (): string {
        $message = (new Message())
            ->setFrom('me@example.com', 'Me')
            ->setTo(['a@example.com' => 'A', 'b@example.com' => 'B'])
            ->setSubject('Hellö')
            ->setEmailFormat('both')
            ->setBodyText(str_repeat('Hello world. ', 50))
            ->setBodyHtml('<p>' . str_repeat('Hello world. ', 50) . '</p>');
        $message->getBodyString();

        return $message->getSubject();
    });
    $suite->add('Mailer: render template + deliver (Debug)', fn(): Closure => function (): string {
        $mailer = new Mailer('default');
        $mailer->setTo('a@example.com')->setSubject('Welcome')->setViewVars(['name' => 'Jane'])
            ->viewBuilder()->setTemplate('welcome');

        return trim($mailer->deliver()['message']);
    });
};
