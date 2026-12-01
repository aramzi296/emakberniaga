<?php

namespace App\Controllers;

use App\Libraries\BatchSchedule;
use App\Models\MarketplaceModel;

class Home extends BaseController
{
    public function welcome(): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->setBody('Selamat Datang di Emak emak sebatam. ini pesan dari API');
    }

    public function index(): \CodeIgniter\HTTP\ResponseInterface
    {
        $market = new MarketplaceModel();
        $filters = [];
        foreach (['kategori' => 50, 'perumahan' => 100] as $field => $length) {
            $value = $this->request->getGet($field);
            $filters[$field] = is_string($value) && mb_check_encoding($value, 'UTF-8')
                && mb_strlen($value) <= $length && ! str_contains($value, "\0") ? $value : '';
        }

        $menu = $preOrder = [];
        foreach ($market->offers(BatchSchedule::now(), $filters['kategori'], $filters['perumahan']) as $offer) {
            if ($offer['batch_type'] === 'PRE_ORDER') {
                $preOrder[] = $offer;
            } else {
                $menu[] = $offer;
            }
        }

        return $this->response
            ->noCache()
            ->setBody(view('home', [
                'title' => 'Menu Hari Ini',
                'categories' => $market->categories(),
                'housingOptions' => $market->housingOptions(),
            ] + compact('filters', 'menu', 'preOrder')));
    }
}
