<?php

namespace Modules\Profile\Controllers;

use App\Controllers\BaseController;
use App\Libraries\UserActivity;
use Modules\Developer\Models\UserActivityModel;

class Logsprofile extends BaseController
{
    public function index()
    {
        if (!$this->session->get('loggedin')) {
            return redirect()->to(site_url('/'));
        }
        $group = (string) $this->session->get('groupid');
        $org = (string) $this->session->get('orgid');
        $user = (string) $this->session->get('userid');
        if (in_array('', [$group, $org, $user], true)) {
            return response()->setStatusCode(403)->setBody('Konteks akun tidak lengkap.');
        }
        $date = request()->getGet('date');
        if ($date !== null && (!is_string($date) || !$this->validDate($date))) {
            return response()->setStatusCode(400)->setBody('Filter log tidak valid.');
        }

        $rows = $dailyActivities = $moduleNames = [];
        $selectedDate = $date;
        $message = '';
        $status = 200;
        try {
            $model = new UserActivityModel();
            $dailyActivities = $model->latestPerDay($group, $org, $user);
            $selectedDate = $date ?? ($dailyActivities[0]['activity_date'] ?? null);
            if ($selectedDate !== null) {
                // The identity always comes from the session, never a request parameter.
                $rows = $model->ownTimeline($group, $org, $user, $selectedDate);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Profile Logs: gagal membaca aktivitas ({type}).', ['type' => get_class($e)]);
            $rows = $dailyActivities = [];
            $message = 'Log aktivitas belum dapat dimuat. Silakan coba kembali.';
            $status = 503;
        }
        if ($dailyActivities) {
            try {
                $moduleNames = UserActivity::moduleNames();
            } catch (\Throwable $e) {
                log_message('error', 'Profile Logs: nama modul belum tersedia ({type}).', ['type' => get_class($e)]);
            }
        }
        $events = UserActivityModel::EVENTS;
        $activity = compact('rows', 'dailyActivities', 'selectedDate', 'message', 'events', 'moduleNames') + [
            'url' => site_url('profile/logsprofile'),
            'anchor' => '#profile-activity-timeline-title',
        ];
        return response()->setStatusCode($status)->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('template/dashboard-light-aside', [
                'pageTitle' => 'Logs profil',
                'documentTitle' => 'Logs Profil | Infinite',
                'profileSummary' => ['days' => $message === '' ? count($dailyActivities) : null,
                    'latest' => $dailyActivities[0]['created_at'] ?? null],
                'contents' => view('Modules\Profile\Views\v_logsprofile', ['activity' => $activity]),
            ]));
    }

    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
