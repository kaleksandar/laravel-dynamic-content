<?php

/* The email with the link to set a password. */

return [
    'invitation' => [
        'subject' => 'Your invitation to :app',
        'greeting' => 'Hello :name,',
        'intro' => 'You have been invited to :app. Set a password to start using your account.',
        'action' => 'Set password',
        'expires' => '{1} This link expires in :count day and works only once.|[0,*] This link expires in :count days and works only once.',
        'ignore' => 'If you did not expect this invitation, you can ignore this email.',
    ],
];
