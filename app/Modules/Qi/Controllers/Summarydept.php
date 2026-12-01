<?php

namespace Modules\Qi\Controllers;

use Modules\Qi\Models\SummaryModel;

class Summarydept extends Summary
{
    public function __construct()
    {
        $this->md = new SummaryModel();
        $selection = request()->getPost('selected_department') ?? request()->getGet('selected_department');
        $this->selectedDepartment = $this->md->restrictToUserDepartment(
            (string) session()->get('groupid'),
            (string) session()->get('orgid'),
            (string) session()->get('userid'),
            is_string($selection) ? $selection : ($selection === null ? null : '')
        );
        $this->userDepartments = $this->md->userDepartments(
            (string) session()->get('groupid'), (string) session()->get('orgid'), (string) session()->get('userid')
        );
    }
}
