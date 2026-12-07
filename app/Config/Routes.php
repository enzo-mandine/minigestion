<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin', [
    'filter' => 'throttle:10,60'
]);
$routes->post('logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');

    $routes->get('clients', 'Clients::index');
    $routes->get('clients/new', 'Clients::new');
    $routes->get('clients/(:num)/show', 'Clients::show/$1');
    $routes->get('clients/(:num)/edit', 'Clients::edit/$1');
    $routes->post('clients', 'Clients::create');
    $routes->post('clients/(:num)/update', 'Clients::update/$1');
    $routes->post('clients/(:num)/delete', 'Clients::delete/$1');

    $routes->get('produits', 'Produits::index');
    $routes->get('produits/new', 'Produits::new');
    $routes->get('produits/(:num)/show', 'Produits::show/$1');
    $routes->get('produits/(:num)/edit', 'Produits::edit/$1');
    $routes->post('produits', 'Produits::create');
    $routes->post('produits/(:num)/update', 'Produits::update/$1');
    $routes->post('produits/(:num)/delete', 'Produits::delete/$1');

    $routes->get('factures', 'Factures::index');
    $routes->get('factures/new', 'Factures::new');
    $routes->get('factures/(:num)', 'Factures::show/$1');

    $routes->post('factures', 'Factures::create');
    $routes->post('factures/(:num)/lignes', 'Factures::ajouterLigne/$1');
    $routes->post('factures/(:num)/lignes/(:num)/delete', 'Factures::retirerLigne/$1/$2');
    $routes->post('factures/(:num)/emettre', 'Factures::emettre/$1');
    $routes->post('factures/(:num)/payer', 'Factures::payer/$1');
    $routes->post('factures/(:num)/annuler', 'Factures::annuler/$1');
    $routes->post('factures/(:num)/delete', 'Factures::delete/$1');

    $routes->get('about', 'About::index');
});
