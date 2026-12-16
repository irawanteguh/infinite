<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseConfig
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>> [filter_name => classname]
     *                                                     or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'user-activity' => \App\Filters\UserActivityFilter::class,
        'auth'          => \App\Filters\AuthFilter::class,
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array<string, array<string, array<string, string>>>|array<string, list<string>>
     */
    
    public array $globals = [

        'before' => [
            'auth' => [
                'except' => [
                    '/',
                    'auth/*',
                    'api/*',
                    'educations/mrmik',
                    'nti/nti',
                    'nti/nti/index',
                    'nti/nti/snapshot',
                    'nti/nti/sensorinternal',
                    'nti/nti/sensorexternal',
                    'nti/nti/sensordigital',
                    'ca/caskrining',
                    'ca/caskrining/index',
                    'ca/caskrining/start',
                    'ca/caskrining/submit',
                    'pe/skm',
                    'pe/skm/visit',
                    'pe/skm/submit',
                    'pe/skm/submitprem',
                    'pe/premgeneral',
                    'pe/premgeneral/visit',
                    'pe/premgeneral/submit',
                    'pe/prem',
                    'pe/prem/submit',
                    'pe/prem/visit',
                    'pe/prom',
                    'pe/prom/submit',
                    'pe/prom/visit',
                ],
            ],

            // 'honeypot',
            // 'csrf',
            // 'invalidchars',
        ],

        'after' => [
            'user-activity' => ['except' => [
                'educations/mrmik',
                'pe/skm',
                'pe/skm/visit',
                'pe/skm/submit',
                'pe/prem',
                'pe/prem/visit',
                'pe/prem/submit',
                'pe/prom',
                'pe/prom/visit',
                'pe/prom/submit',
                'pe/premgeneral',
                'pe/premgeneral/visit',
                'pe/premgeneral/submit',
                'pe/skm/submitprem',
            ]],
            'toolbar' => ['except' => ['auth/signin', 'auth/changepassword', 'auth/auth/changepassword', 'educations/mrmik']],
            // 'honeypot',
            // 'secureheaders',
        ],

    ];


    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'post' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [];
}
