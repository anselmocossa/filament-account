<?php

use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Models\Contact;
use Filament\Account\Pages\Security;
use Filament\Account\Tests\Support\SentMessages;

it('joins the panel second steps when there is a sender', function () {
    signIn();
    $this->get(Security::getUrl())->assertOk();

    expect(SmsAuthentication::isRegistered())->toBeTrue();
});

it('sends a code to the main verified phone and accepts it once', function () {
    $user = signIn();
    $user->accountContacts()->create(['type' => Contact::PHONE, 'value' => '+258843124580', 'is_primary' => true, 'verified_at' => now()]);

    $sms = SmsAuthentication::make();
    $sms->enable($user);

    expect($sms->isEnabled($user))->toBeTrue()
        ->and($sms->sendCode($user))->toBeTrue()
        ->and(SentMessages::last()['phone'])->toBe('+258843124580');

    $code = SentMessages::code();

    expect($sms->verifyCode('000000', $user))->toBeFalse()
        ->and($sms->verifyCode($code, $user))->toBeTrue()
        ->and($sms->verifyCode($code, $user))->toBeFalse();
});

it('is off without a verified phone', function () {
    $user = signIn();
    SmsAuthentication::make()->enable($user);

    expect(SmsAuthentication::make()->isEnabled($user))->toBeFalse();
});
