<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('api/welcome', 'Home::welcome');

$routes->get('daftar', 'Account::registrationForm');
$routes->post('daftar', 'Account::register');
$routes->get('masuk', 'Account::loginForm');
$routes->post('masuk', 'Account::login');
$routes->get('lupa-kata-sandi', 'PasswordRecovery::forgot');
$routes->post('lupa-kata-sandi', 'PasswordRecovery::request');
$routes->get('atur-ulang-kata-sandi', 'PasswordRecovery::resetForm');
$routes->post('atur-ulang-kata-sandi', 'PasswordRecovery::reset');

$routes->get('profil', 'Account::profile', ['filter' => 'account']);
$routes->post('profil', 'Account::updateProfile', ['filter' => 'account']);
$routes->post('keluar', 'Account::logout', ['filter' => 'account']);
$routes->get('keranjang', 'Cart::index');
$routes->post('keranjang/tambah', 'Cart::add');
$routes->post('keranjang/ganti', 'Cart::replace');
$routes->post('keranjang/ubah', 'Cart::update');
$routes->get('checkout', 'Checkout::index', ['filter' => 'account']);
$routes->post('checkout', 'Checkout::submit', ['filter' => ['checkout-csrf', 'account']]);
$routes->group('pesanan', ['filter' => 'account'], static function (RouteCollection $routes): void {
    $routes->get('', 'Orders::buyerIndex');
    $routes->get('konfirmasi/(:num)', 'Orders::confirmation/$1');
    $routes->get('(:num)', 'Orders::buyerDetail/$1');
    $routes->post('(:num)/batal', 'Orders::buyerAction/$1');
});
$routes->get('penjual', 'Seller::index', ['filter' => 'account']);
$routes->post('penjual/buat', 'Seller::createShop', ['filter' => 'account']);
$routes->get('penjual/lapak/(:num)', 'Seller::shopLink/$1', ['filter' => 'account:shop']);
$routes->group('penjual', ['filter' => 'account:seller'], static function (RouteCollection $routes): void {
    $routes->get('pesanan', 'Orders::sellerIndex');
    $routes->get('pesanan/(:num)', 'Orders::sellerDetail/$1');
    $routes->post('pesanan/(:num)/aksi', 'Orders::sellerAction/$1');
    $routes->post('lapak', 'Seller::updateShop');
    $routes->post('lapak/status', 'Seller::shopStatus');
    $routes->get('produk/baru', 'Seller::productForm');
    $routes->post('produk/baru', 'Seller::saveProduct');
    $routes->get('produk/(:num)/edit', 'Seller::productForm/$1');
    $routes->post('produk/(:num)/edit', 'Seller::saveProduct/$1');
    foreach (['jual-lagi', 'lintas-hari', 'pre-order'] as $kind) {
        $routes->get('produk/(:num)/' . $kind, 'Seller::batchForm/$1/' . $kind);
        $routes->post('produk/(:num)/' . $kind, 'Seller::createBatch/$1/' . $kind);
    }
    $routes->post('batch/(:num)/status', 'Seller::batchStatus/$1');
});
$routes->group('admin', ['filter' => 'account:admin'], static function (RouteCollection $routes): void {
    $routes->get('', 'Admin::index');
    $routes->get('laporan', 'Admin::report');
    $routes->get('laporan/ekspor', 'Admin::export');
    $routes->get('pemulihan', 'PasswordRecovery::adminIndex');
    $routes->post('pemulihan/(:num)', 'PasswordRecovery::adminAction/$1');
    $routes->get('(:segment)/baru', 'Admin::edit/$1');
    $routes->get('(:segment)/(:num)', 'Admin::edit/$1/$2');
    $routes->post('(:segment)/(:num)', 'Admin::save/$1/$2');
    $routes->get('(:segment)', 'Admin::listing/$1');
});
