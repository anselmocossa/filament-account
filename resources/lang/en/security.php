<?php

return [
    'checkup' => [
        'heading' => 'Security check-up',
        'description' => ':done of :total recommendations done.',
        'quick' => 'What is missing takes two minutes.',
        'badge_tooltip' => 'Security recommendations to review',

        'app' => [
            'todo' => 'Set up an authenticator app',
            'todo_description' => 'It is the safest second step. A code by SMS can be hijacked with a SIM swap.',
            'done' => 'Authenticator app set up',
            'done_description' => 'It is the safest second step and works offline.',
            'short' => 'the authenticator app',
            'action' => 'Set up',
        ],

        'sessions' => [
            'todo' => 'A session unused for :days days',
            'todo_description' => ':device, in :location. If you no longer use that device, end the session.',
            'done' => 'No forgotten sessions',
            'done_description' => 'Every open session was used in the last :days days.',
            'short' => 'reviewing an old session',
            'action' => 'Review',
        ],

        'password' => [
            'todo' => 'Change your password',
            'todo_description' => 'It was last changed :ago. An old password may already be in a data leak.',
            'done' => 'Password up to date',
            'done_description' => 'Changed :ago.',
            'done_description_unknown' => 'Change it if you use it anywhere else.',
            'short' => 'changing the password',
            'action' => 'Change',
        ],

        'recovery_contact' => [
            'todo' => 'Add a recovery phone or e-mail',
            'todo_description' => 'If you lose access, you recover the account through one of them.',
            'done' => 'Recovery phone and e-mail verified',
            'done_description' => 'If you lose access, you recover the account through one of them.',
            'short' => 'a recovery contact',
            'action' => 'Add',
        ],

        'recovery_codes' => [
            'todo' => 'Save your recovery codes',
            'todo_description' => ':left of :total left. They help when your phone is not at hand.',
            'todo_description_no_app' => 'They come with the authenticator app. They help when your phone is not at hand.',
            'done' => 'Recovery codes saved',
            'done_description' => ':left of :total left.',
            'short' => 'the recovery codes',
            'action' => 'Generate new',
        ],
    ],

    'ways' => [
        'heading' => 'Ways to sign in',
        'description' => 'What you use to open the account, besides the e-mail.',
    ],

    'password' => [
        'label' => 'Password',
        'changed_on' => 'Changed on :date.',
        'never_changed' => 'Not changed on this account yet.',
        'change' => 'Change',
        'heading' => 'Change password',
        'description' => 'Use one you do not use anywhere else.',
        'current' => 'Current password',
        'new' => 'New password',
        'repeat' => 'Repeat the new password',
        'end_others' => 'Sign out of the other devices',
        'submit' => 'Change password',
        'changed' => 'Password changed',
        'rule_length' => ':count characters (minimum :min)',
        'rule_mix' => 'Letters and numbers',
        'rule_leaks' => 'Not found in known data leaks',
    ],

    'passkeys' => [
        'label' => 'Passkeys',
        'description' => 'Sign in with your fingerprint, face or phone PIN, without a password.',
        'count' => '{0} None|{1} 1 passkey|[2,*] :count passkeys',
        'add' => 'Add',
        'manage' => 'Manage',
        'heading' => 'Passkeys',
    ],

    'two_steps' => [
        'heading' => 'Two-step verification',
        'description' => 'After the password we ask for a code. Methods go from the safest to the least safe.',
        'app' => 'Authenticator app',
        'app_description' => 'Google Authenticator, Microsoft Authenticator or another. Works offline.',
        'email' => 'Code by e-mail',
        'email_description' => 'To :email. Valid for :minutes minutes.',
        'sms' => 'Code by :channels',
        'sms_description' => 'To :phone. Arrives even without mobile data, but it is the least safe.',
        'sms_no_phone' => 'Needs a verified phone in your profile. Arrives even without mobile data, but it is the least safe.',
        'recommended' => 'Recommended',
        'active' => 'Active',
        'main' => 'Main',
        'set_up' => 'Set up',
        'disable' => 'Turn off',
    ],

    'recovery' => [
        'label' => 'Recovery codes',
        'description' => ':left of :total left. They help when your phone is not at hand.',
        'regenerate' => 'Generate new',
    ],

    'devices' => [
        'heading' => 'Signed-in devices',
        'description' => 'Where the account is open right now. End what you do not recognise.',
        'empty' => 'No open sessions',
        'active_now' => 'active now',
        'no_second_step' => 'skips the 2 steps',
        'idle' => 'Unused for :days days',
        'trusted_until' => 'Trusted until :date',
        'end' => 'End',
        'end_heading' => 'End the session on :device?',
        'end_description' => 'Whoever uses that device is signed out and needs the password again.',
        'end_others' => 'End the other sessions',
        'end_others_description' => 'Signs you out of :devices. This device stays signed in.',
        'end_others_submit' => 'End the sessions',
        'ended' => '{0} There were no other sessions|{1} We ended 1 session|[2,*] We ended :count sessions',
        'footer_idle' => 'A session closes by itself after :days days without use.',
        'footer_trusted' => 'A trusted device only asks for the 2 steps again after :days days.',
    ],

    'recent' => [
        'heading' => 'Recent activity',
        'empty' => 'No activity yet.',
        'all' => 'See all activity',
        'yesterday' => 'yesterday',
        'signed_in' => 'Signed in on :browser',
        'failed' => 'Failed sign-in, :location',
    ],

    'identity' => [
        'heading' => 'Identity confirmation',
        'description' => 'Before changing the e-mail, security or keys, we ask for the password again. It is valid for :hours hours.',
        'confirmed' => 'Confirmed',
    ],

    'alerts' => [
        'heading' => 'E-mail alerts',
        'description' => 'We always tell you when someone signs in on a new device or gets the password wrong :count times. It cannot be turned off.',
    ],

    'sms' => [
        'login_label' => 'Code by SMS or WhatsApp',
        'code_label' => '6-digit code',
        'sent_to' => 'We sent the code to :phone.',
        'resend' => 'Send another code',
        'resent' => 'We sent another code.',
        'throttled' => 'Too many codes requested. Wait a few minutes.',
        'invalid' => 'The code is wrong or has expired.',
        'message' => ':code is your :brand code. It is valid for :minutes minutes. Do not share it with anyone.',
        'change_number' => 'Change the number',
        'disable_heading' => 'Turn off the code by SMS?',
        'disable_description' => 'We stop sending the code to your phone when you sign in.',
    ],

    'trusted' => [
        'checkbox' => 'Do not ask for the code again on this device for :days days',
    ],

    'activity' => [
        'password_changed' => 'Changed the password',
        'password_reset' => 'Reset the password',
        'device_trusted' => 'Trusted a device',
        'app_enabled' => 'Turned on the authenticator app',
        'app_disabled' => 'Turned off the authenticator app',
        'email_enabled' => 'Turned on the code by e-mail',
        'email_disabled' => 'Turned off the code by e-mail',
        'sms_enabled' => 'Turned on the code by SMS',
        'sms_disabled' => 'Turned off the code by SMS',
        'recovery_codes_regenerated' => 'Generated new recovery codes',
        'trusted_devices_on' => 'Turned on trusted devices',
        'trusted_devices_off' => 'Turned off trusted devices',
        'session_ended' => 'Ended the session on :device',
        'other_sessions_ended' => 'Ended the other sessions',
        'reported_not_me' => 'Reported a sign-in they did not recognise',
        'unknown' => 'Security',
    ],
];
