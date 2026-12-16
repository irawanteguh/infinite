<?php

namespace Modules\Educations\Controllers;

use CodeIgniter\Controller;

class Mrmik extends Controller
{
    public function index(): string
    {
        $groups = require __DIR__ . '/../Config/MrmikMaterials.php';

        return view('Modules\Educations\Views\v_mrmik', ['groups' => $groups]);
    }
}
