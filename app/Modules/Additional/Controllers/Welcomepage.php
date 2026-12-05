<?php

namespace Modules\Additional\Controllers;

use App\Controllers\BaseController;

class Welcomepage extends BaseController
{
    public function index(){
        if (!$this->session->get('loggedin')) {
            return redirect()->to(site_url('/'));
        }

        $data = [
            'name'    => $this->session->get('name'),
            'email'   => $this->session->get('email'),
            'orgname' => $this->session->get('orgname'),
            'address' => $this->session->get('address'),
            'emailorg' => $this->session->get('emailorg'),
        ];

        return response()
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('template/dashboard-light-aside', [
                'contents' => view('Modules\Additional\Views\v_welcomepage', $data),
            ]));
    }

}
