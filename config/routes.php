<?php

/**
 * Definição de Rotas
 */

use App\Core\Router;

// Rotas públicas
$router->addRoute('GET', '/', 'HomeController@index');
$router->addRoute('GET', '/debug', 'HomeController@debug');
$router->addRoute('GET', '/access', 'AuthController@access');
$router->addRoute('POST', '/find-guild', 'AuthController@findGuild');
$router->addRoute('POST', '/find-guild-admin', 'AuthController@findGuildAdmin');

// Rotas de autenticação da guilda (mesmo login para membros e admin)
$router->addRoute('GET', '/{guild-slug}/login', 'AuthController@loginForm');
$router->addRoute('POST', '/{guild-slug}/login', 'AuthController@login');

// Logout
$router->addRoute('POST', '/{guild-slug}/logout', 'AuthController@logout');

// Rotas do dashboard (membros)
$router->addRoute('GET', '/{guild-slug}/dashboard', 'DashboardController@index');
$router->addRoute('GET', '/{guild-slug}/dashboard/notifications', 'DashboardController@notifications');
$router->addRoute('POST', '/{guild-slug}/dashboard/notifications/read', 'DashboardController@markNotificationRead');
$router->addRoute('POST', '/{guild-slug}/dashboard/notifications/delete', 'DashboardController@deleteNotification');

// Rotas de perfil
$router->addRoute('GET', '/{guild-slug}/profile/edit', 'ProfileController@edit');
$router->addRoute('POST', '/{guild-slug}/profile/update', 'ProfileController@update');
$router->addRoute('GET', '/{guild-slug}/profile/{user-id}', 'ProfileController@view');

// Rotas do painel admin (deve vir depois da rota /admin/login)
$router->addRoute('GET', '/{guild-slug}/admin', 'AdminController@index');
$router->addRoute('GET', '/{guild-slug}/admin/membros', 'AdminController@members');
$router->addRoute('POST', '/{guild-slug}/admin/membros/ban', 'AdminController@ban');
$router->addRoute('POST', '/{guild-slug}/admin/emblem/update', 'AdminController@updateEmblem');
$router->addRoute('POST', '/{guild-slug}/admin/planning/create', 'AdminController@createPlanningCard');
$router->addRoute('POST', '/{guild-slug}/admin/planning/update', 'AdminController@updatePlanningCard');
$router->addRoute('POST', '/{guild-slug}/admin/planning/delete', 'AdminController@deletePlanningCard');
$router->addRoute('POST', '/{guild-slug}/admin/planning/publish', 'AdminController@publishPlanningCard');
$router->addRoute('GET', '/{guild-slug}/admin/avisos', 'AdminController@announcements');
$router->addRoute('GET', '/{guild-slug}/admin/eventos', 'AdminController@events');
$router->addRoute('GET', '/{guild-slug}/admin/notifications', 'AdminController@notifications');
$router->addRoute('POST', '/{guild-slug}/admin/notifications/read', 'AdminController@markNotificationRead');
$router->addRoute('POST', '/{guild-slug}/admin/notifications/delete', 'AdminController@deleteNotification');
$router->addRoute('GET', '/{guild-slug}/admin/notifications/api', 'AdminController@getNotifications');
$router->addRoute('POST', '/{guild-slug}/admin/notifications/approve-nickname', 'AdminController@approveNicknameFromNotification');
$router->addRoute('POST', '/{guild-slug}/admin/notifications/reject-nickname', 'AdminController@rejectNicknameFromNotification');

// Rotas de solicitação de alteração de nickname
$router->addRoute('POST', '/{guild-slug}/nickname/request', 'NicknameController@request');
$router->addRoute('GET', '/{guild-slug}/admin/nickname-requests', 'NicknameController@listRequests');
$router->addRoute('POST', '/{guild-slug}/admin/nickname/approve', 'NicknameController@approve');
$router->addRoute('POST', '/{guild-slug}/admin/nickname/reject', 'NicknameController@reject');

// Rotas de solicitações gerais
$router->addRoute('GET', '/{guild-slug}/requests/create', 'RequestController@createForm');
$router->addRoute('POST', '/{guild-slug}/requests/create', 'RequestController@create');
$router->addRoute('GET', '/{guild-slug}/requests/my', 'RequestController@myRequests');
$router->addRoute('GET', '/{guild-slug}/admin/requests', 'RequestController@adminRequests');
$router->addRoute('POST', '/{guild-slug}/admin/requests/approve', 'RequestController@approve');
$router->addRoute('POST', '/{guild-slug}/admin/requests/reject', 'RequestController@reject');

