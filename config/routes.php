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
$router->addRoute('GET', '/{guild-slug}/admin/membros/relatorio', 'AdminController@membersReport');
$router->addRoute('POST', '/{guild-slug}/admin/membros/ban', 'AdminController@ban');
$router->addRoute('POST', '/{guild-slug}/admin/emblem/update', 'AdminController@updateEmblem');
$router->addRoute('POST', '/{guild-slug}/admin/planning/create', 'AdminController@createPlanningCard');
$router->addRoute('POST', '/{guild-slug}/admin/planning/update', 'AdminController@updatePlanningCard');
$router->addRoute('POST', '/{guild-slug}/admin/planning/delete', 'AdminController@deletePlanningCard');
$router->addRoute('POST', '/{guild-slug}/admin/planning/publish', 'AdminController@publishPlanningCard');
// Rotas de avisos - rotas específicas primeiro, depois rotas com parâmetros
$router->addRoute('GET', '/{guild-slug}/admin/avisos/create', 'AdminController@createAnnouncementForm');
$router->addRoute('POST', '/{guild-slug}/admin/avisos/create', 'AdminController@createAnnouncement');
$router->addRoute('GET', '/{guild-slug}/admin/avisos/{announcement-id}/edit', 'AdminController@editAnnouncementForm');
$router->addRoute('POST', '/{guild-slug}/admin/avisos/{announcement-id}/update', 'AdminController@updateAnnouncement');
$router->addRoute('POST', '/{guild-slug}/admin/avisos/{announcement-id}/delete', 'AdminController@deleteAnnouncement');
$router->addRoute('POST', '/{guild-slug}/admin/avisos/{announcement-id}/toggle-pin', 'AdminController@toggleAnnouncementPin');
$router->addRoute('GET', '/{guild-slug}/admin/avisos', 'AdminController@announcements');
// Rotas de eventos - rotas específicas primeiro, depois rotas com parâmetros
$router->addRoute('GET', '/{guild-slug}/admin/eventos/create', 'AdminController@createEventForm');
$router->addRoute('POST', '/{guild-slug}/admin/eventos/create', 'AdminController@createEvent');
$router->addRoute('GET', '/{guild-slug}/admin/eventos/{event-id}/edit', 'AdminController@editEventForm');
$router->addRoute('POST', '/{guild-slug}/admin/eventos/{event-id}/update', 'AdminController@updateEvent');
$router->addRoute('POST', '/{guild-slug}/admin/eventos/{event-id}/delete', 'AdminController@deleteEvent');
$router->addRoute('GET', '/{guild-slug}/admin/eventos/{event-id}/inscricoes', 'AdminController@eventRegistrations');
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

// Rotas de eventos e camps
$router->addRoute('GET', '/{guild-slug}/events/line-members', 'EventController@getLineMembers');
$router->addRoute('POST', '/{guild-slug}/events/{event-id}/register', 'EventController@registerCamp');

// Rotas de lines
$router->addRoute('GET', '/{guild-slug}/dashboard/my-line', 'LineController@myLine');
$router->addRoute('POST', '/{guild-slug}/dashboard/my-line/create', 'LineController@createLine');
$router->addRoute('GET', '/{guild-slug}/dashboard/my-line/members', 'LineController@getGuildMembers');
$router->addRoute('POST', '/{guild-slug}/dashboard/my-line/invite', 'LineController@inviteMember');
$router->addRoute('GET', '/{guild-slug}/dashboard/my-line/invitations', 'LineController@invitations');
$router->addRoute('POST', '/{guild-slug}/dashboard/my-line/invitations/accept', 'LineController@acceptInvitation');
$router->addRoute('POST', '/{guild-slug}/dashboard/my-line/invitations/reject', 'LineController@rejectInvitation');
$router->addRoute('POST', '/{guild-slug}/dashboard/my-line/remove-member', 'LineController@removeMember');
// Rota antiga removida - usar /invite ao invés de /add-member
$router->addRoute('GET', '/{guild-slug}/admin/lines', 'AdminController@lines');
$router->addRoute('POST', '/{guild-slug}/admin/lines/award-victory', 'AdminController@awardLineVictory');

