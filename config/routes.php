<?php
/**
 * Routes configuration.
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * It's loaded within the context of `Application::routes()` method which
 * receives a `RouteBuilder` instance `$routes` as method argument.
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

/*
 * This file is loaded in the context of the `Application` class.
 * So you can use `$this` to reference the application class instance
 * if required.
 */
return function (RouteBuilder $routes): void {
    /*
     * The default class to use for all routes
     *
     * The following route classes are supplied with CakePHP and are appropriate
     * to set as the default:
     *
     * - Route
     * - InflectedRoute
     * - DashedRoute
     *
     * If no call is made to `Router::defaultRouteClass()`, the class used is
     * `Route` (`Cake\Routing\Route\Route`)
     *
     * Note that `Route` does not do any inflections on URLs which will result in
     * inconsistently cased URLs when used with `{plugin}`, `{controller}` and
     * `{action}` markers.
     */
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        /*
         * Here, we are connecting '/' (base path) to a controller called 'Pages',
         * its action called 'display', and we pass a param to select the view file
         * to use (in this case, templates/Pages/home.php)...
         */
        $builder->connect('/', ['controller' => 'Users', 'action' => 'login']);
        $builder->connect('/logout', ['controller' => 'Users', 'action' => 'logout']);
        $builder->connect('/profile', ['controller' => 'Users', 'action' => 'profile']);
        $builder->connect('/register', ['controller' => 'Users', 'action' => 'register']);
        $builder->connect('/register/counselor', ['controller' => 'Users', 'action' => 'registerCounselor']);
        $builder->connect('/student', ['controller' => 'Dashboard', 'action' => 'student']);
        $builder->connect('/student/results', ['controller' => 'Dashboard', 'action' => 'results']);
        $builder->connect('/student/support', ['controller' => 'Dashboard', 'action' => 'support']);
        $builder->connect('/student/breathing', ['controller' => 'Dashboard', 'action' => 'breathing']);
        $builder->connect('/student/referrals/{id}', ['controller' => 'StudentReferrals', 'action' => 'view'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        $builder->connect('/student/referrals/{id}/agree', ['controller' => 'StudentReferrals', 'action' => 'agree'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        $builder->connect('/student/referrals/{id}/keep', ['controller' => 'StudentReferrals', 'action' => 'keep'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        // Student wellness assessment
        $builder->connect('/student/assessment', ['controller' => 'Assessments', 'action' => 'take']);
        $builder->connect('/student/assessment/{id}', ['controller' => 'Assessments', 'action' => 'result'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\d+']);
        $builder->connect('/counselor', ['controller' => 'Counselor', 'action' => 'overview']);
        $builder->connect('/admin', ['controller' => 'Dashboard', 'action' => 'admin']);

        // Language switch (English / BM)
        $builder->connect('/lang/{code}', ['controller' => 'Language', 'action' => 'change'])
            ->setPass(['code'])
            ->setPatterns(['code' => 'en|ms']);

        // Student appointments
        $builder->connect('/student/book', ['controller' => 'Appointments', 'action' => 'book']);
        $builder->connect('/student/sessions', ['controller' => 'Appointments', 'action' => 'index']);
        $builder->connect('/student/sessions/{id}', ['controller' => 'Appointments', 'action' => 'view'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\d+']);
        $builder->connect('/student/sessions/{id}/cancel', ['controller' => 'Appointments', 'action' => 'cancel'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\d+']);

        $builder->connect('/student/sessions/{id}/accept', ['controller' => 'Appointments', 'action' => 'acceptProposal'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        $builder->connect('/student/sessions/{id}/decline', ['controller' => 'Appointments', 'action' => 'declineProposal'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);

        // Counselor appointments
        $builder->connect('/counselor/appointments', ['controller' => 'CounselorAppointments', 'action' => 'index']);
        $builder->connect('/counselor/appointments/{id}', ['controller' => 'CounselorAppointments', 'action' => 'view'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\d+']);
        foreach (['confirm', 'propose', 'decline', 'cancel'] as $action) {
            $builder->connect('/counselor/appointments/{id}/' . $action, ['controller' => 'CounselorAppointments', 'action' => $action])
                ->setPass(['id'])
                ->setPatterns(['id' => '\d+']);
        }

        // Counselor referrals
        $builder->connect('/counselor/appointments/{id}/refer', ['controller' => 'CounselorReferrals', 'action' => 'refer'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        $builder->connect('/counselor/referrals/{id}/withdraw', ['controller' => 'CounselorReferrals', 'action' => 'withdraw'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        $builder->connect('/counselor/referrals/{id}/accept', ['controller' => 'CounselorReferrals', 'action' => 'accept'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);
        $builder->connect('/counselor/referrals/{id}/decline', ['controller' => 'CounselorReferrals', 'action' => 'decline'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);

        // Counselor availability
        $builder->connect('/counselor/availability', ['controller' => 'CounselorAvailability', 'action' => 'index']);
        $builder->connect('/counselor/calendar', ['controller' => 'CounselorCalendar', 'action' => 'index']);
        $builder->connect('/counselor/availability/add', ['controller' => 'CounselorAvailability', 'action' => 'add']);
        $builder->connect('/counselor/availability/clear-day', ['controller' => 'CounselorAvailability', 'action' => 'clearDay']);
        $builder->connect('/counselor/availability/{id}/remove', ['controller' => 'CounselorAvailability', 'action' => 'remove'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);

        // Notifications (students and counselors)
        $builder->connect('/notifications', ['controller' => 'Notifications', 'action' => 'index']);
        $builder->connect('/notifications/read-all', ['controller' => 'Notifications', 'action' => 'readAll']);
        $builder->connect('/notifications/{id}/open', ['controller' => 'Notifications', 'action' => 'open'])
            ->setPass(['id'])
            ->setPatterns(['id' => '\\d+']);

        /*
         * ...and connect the rest of 'Pages' controller's URLs.
         */
        $builder->connect('/pages/*', 'Pages::display');

        /*
         * Connect catchall routes for all controllers.
         *
         * The `fallbacks` method is a shortcut for
         *
         * ```
         * $builder->connect('/{controller}', ['action' => 'index']);
         * $builder->connect('/{controller}/{action}/*', []);
         * ```
         *
         * It is NOT recommended to use fallback routes after your initial prototyping phase!
         * See https://book.cakephp.org/5/en/development/routing.html#fallbacks-method for more information
         */
        $builder->fallbacks();
    });

    /*
     * If you need a different set of middleware or none at all,
     * open new scope and define routes there.
     *
     * ```
     * $routes->scope('/api', function (RouteBuilder $builder): void {
     *     // No $builder->applyMiddleware() here.
     *
     *     // Parse specified extensions from URLs
     *     // $builder->setExtensions(['json', 'xml']);
     *
     *     // Connect API actions here.
     * });
     * ```
     */
};