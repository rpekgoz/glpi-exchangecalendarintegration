<?php
/**
 * Exchange Calendar Integration — inc/planning_helper.class.php
 * RBAC kullanıcı listesi + GLPI event sorgusu
 *
 * @author  Raşit PEKGÖZ
 * @license GPLv2+
 */

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginExchangecalendarintegrationPlanningHelper
{
    // GLPI event renkleri (Total tab için)
    private const COLORS = [
        'ticket_task'  => ['bg' => '#ef4444', 'border' => '#dc2626'],
        'change_task'  => ['bg' => '#3b82f6', 'border' => '#2563eb'],
        'problem_task' => ['bg' => '#8b5cf6', 'border' => '#7c3aed'],
        'project_task' => ['bg' => '#22c55e', 'border' => '#16a34a'],
        'reminder'     => ['bg' => '#f97316', 'border' => '#ea580c'],
    ];

    // -----------------------------------------------------------------------
    // RBAC — İzin verilen kullanıcı ID listesi
    // -----------------------------------------------------------------------

    /**
     * Oturumu açık kullanıcının rolüne göre görebileceği kullanıcı ID'leri
     */
    public static function getAllowedUserIds(): array
    {
        global $DB;

        $profile = $_SESSION['glpiactiveprofile']['name'] ?? '';
        $my_id   = (int) Session::getLoginUserID();

        // Super-Admin → tüm aktif kullanıcılar
        if ($profile === 'Super-Admin') {
            $rows = $DB->request([
                'SELECT' => 'id',
                'FROM'   => 'glpi_users',
                'WHERE'  => ['is_active' => 1, 'is_deleted' => 0],
            ]);
            return array_column(iterator_to_array($rows), 'id');
        }

        // Supervisor → kendi personeli + kendisi
        if ($profile === 'Supervisor') {
            $rows = $DB->request([
                'SELECT' => 'id',
                'FROM'   => 'glpi_users',
                'WHERE'  => [
                    'users_id_supervisor' => $my_id,
                    'is_active'           => 1,
                    'is_deleted'          => 0,
                ],
            ]);
            $ids = array_column(iterator_to_array($rows), 'id');
            return array_unique(array_merge([$my_id], $ids));
        }

        // Diğerleri (Technician vb.) → sadece kendisi
        return [$my_id];
    }

    // -----------------------------------------------------------------------
    // Kullanıcı listesi (sol panel için)
    // -----------------------------------------------------------------------

    /**
     * Kullanıcı adı + e-posta bilgilerini döndür
     */
    public static function getAllowedUsers(): array
    {
        global $DB;

        $ids = self::getAllowedUserIds();
        if (empty($ids)) {
            return [];
        }

        $rows = $DB->request([
            'SELECT' => ['id', 'name', 'firstname', 'realname'],
            'FROM'   => 'glpi_users',
            'WHERE'  => ['id' => $ids],
            'ORDER'  => 'realname ASC',
        ]);

        $users = [];
        foreach ($rows as $row) {
            $label     = trim($row['firstname'] . ' ' . $row['realname']) ?: $row['name'];
            $email     = UserEmail::getDefaultForUser($row['id']);
            $users[]   = [
                'id'    => $row['id'],
                'label' => $label,
                'email' => $email ?: '',
            ];
        }

        return $users;
    }

    // -----------------------------------------------------------------------
    // GLPI Events (Total tab için)
    // -----------------------------------------------------------------------

    /**
     * Belirtilen tarih aralığındaki GLPI etkinliklerini FullCalendar formatında döndür
     *
     * @param  string $start    Y-m-d veya ISO8601
     * @param  string $end      Y-m-d veya ISO8601
     * @param  array  $user_ids Filtrelenecek kullanıcı ID'leri (boşsa tüm izinliler)
     * @return array
     */
    public static function getGlpiEvents(string $start, string $end, array $user_ids = []): array
    {
        if (empty($user_ids)) {
            $user_ids = self::getAllowedUserIds();
        }

        // Sadece kendi izin listesindeki kullanıcıları kullan
        $allowed = self::getAllowedUserIds();
        $user_ids = array_values(array_intersect($user_ids, $allowed));

        if (empty($user_ids)) {
            return [];
        }

        $events = [];

        $events = array_merge($events, self::getTicketTasks($start, $end, $user_ids));
        $events = array_merge($events, self::getChangeTasks($start, $end, $user_ids));
        $events = array_merge($events, self::getProblemTasks($start, $end, $user_ids));
        $events = array_merge($events, self::getProjectTasks($start, $end, $user_ids));
        $events = array_merge($events, self::getReminders($start, $end, $user_ids));
        $events = array_merge($events, self::getPlanningExternalEvents($start, $end, $user_ids));

        return $events;
    }

    // -----------------------------------------------------------------------
    // Ticket Tasks
    // -----------------------------------------------------------------------

    private static function getTicketTasks(string $start, string $end, array $user_ids): array
    {
        global $DB;

        $rows = $DB->request([
            'SELECT'     => [
                'glpi_tickettasks.id',
                'glpi_tickettasks.tickets_id',
                'glpi_tickettasks.content',
                'glpi_tickettasks.begin',
                'glpi_tickettasks.end',
                'glpi_tickettasks.users_id',
                'glpi_tickets.name AS ticket_name',
            ],
            'FROM'       => 'glpi_tickettasks',
            'LEFT JOIN'  => [
                'glpi_tickets' => [
                    'ON' => [
                        'glpi_tickettasks' => 'tickets_id',
                        'glpi_tickets'     => 'id',
                    ],
                ],
            ],
            'WHERE'      => [
                'glpi_tickettasks.users_id' => $user_ids,
                ['glpi_tickettasks.begin' => ['>', $start]],
                ['glpi_tickettasks.begin' => ['<', $end]],
            ],
        ]);

        $events = [];
        $c = self::COLORS['ticket_task'];

        foreach ($rows as $row) {
            if (empty($row['begin'])) continue;

            $title   = '[ITSM] [Ticket #' . $row['tickets_id'] . '] ' . ($row['ticket_name'] ?: 'Görev');
            $tooltip = "<b>{$title}</b><br>" . nl2br(htmlspecialchars(substr($row['content'] ?? '', 0, 100)));

            $events[] = [
                'id'              => 'glpi_tt_' . $row['id'],
                'title'           => $title,
                'start'           => $row['begin'],
                'end'             => $row['end'] ?: $row['begin'],
                'editable'        => false,
                'is_glpi'         => true,
                'glpi_type'       => 'ticket_task',
                'tooltip'         => $tooltip,
                'url'             => '/front/ticket.form.php?id=' . $row['tickets_id'],
            ];
        }

        return $events;
    }

    // -----------------------------------------------------------------------
    // Change Tasks
    // -----------------------------------------------------------------------

    private static function getChangeTasks(string $start, string $end, array $user_ids): array
    {
        global $DB;

        if (!$DB->tableExists('glpi_changetasks')) return [];

        $rows = $DB->request([
            'SELECT'    => [
                'glpi_changetasks.id',
                'glpi_changetasks.changes_id',
                'glpi_changetasks.content',
                'glpi_changetasks.begin',
                'glpi_changetasks.end',
                'glpi_changetasks.users_id',
                'glpi_changes.name AS change_name',
            ],
            'FROM'      => 'glpi_changetasks',
            'LEFT JOIN' => [
                'glpi_changes' => [
                    'ON' => ['glpi_changetasks' => 'changes_id', 'glpi_changes' => 'id'],
                ],
            ],
            'WHERE'     => [
                'glpi_changetasks.users_id' => $user_ids,
                ['glpi_changetasks.begin' => ['>', $start]],
                ['glpi_changetasks.begin' => ['<', $end]],
            ],
        ]);

        $events = [];
        $c = self::COLORS['change_task'];

        foreach ($rows as $row) {
            if (empty($row['begin'])) continue;
            $title    = '[ITSM] [Change #' . $row['changes_id'] . '] ' . ($row['change_name'] ?: 'Görev');
            $events[] = [
                'id'              => 'glpi_ct_' . $row['id'],
                'title'           => $title,
                'start'           => $row['begin'],
                'end'             => $row['end'] ?: $row['begin'],
                'editable'        => false,
                'is_glpi'         => true,
                'glpi_type'       => 'change_task',
            ];
        }

        return $events;
    }

    // -----------------------------------------------------------------------
    // Problem Tasks
    // -----------------------------------------------------------------------

    private static function getProblemTasks(string $start, string $end, array $user_ids): array
    {
        global $DB;

        if (!$DB->tableExists('glpi_problemtasks')) return [];

        $rows = $DB->request([
            'SELECT'    => [
                'glpi_problemtasks.id',
                'glpi_problemtasks.problems_id',
                'glpi_problemtasks.begin',
                'glpi_problemtasks.end',
                'glpi_problemtasks.users_id',
                'glpi_problems.name AS problem_name',
            ],
            'FROM'      => 'glpi_problemtasks',
            'LEFT JOIN' => [
                'glpi_problems' => [
                    'ON' => ['glpi_problemtasks' => 'problems_id', 'glpi_problems' => 'id'],
                ],
            ],
            'WHERE'     => [
                'glpi_problemtasks.users_id' => $user_ids,
                ['glpi_problemtasks.begin' => ['>', $start]],
                ['glpi_problemtasks.begin' => ['<', $end]],
            ],
        ]);

        $events = [];
        $c = self::COLORS['problem_task'];

        foreach ($rows as $row) {
            if (empty($row['begin'])) continue;
            $events[] = [
                'id'              => 'glpi_pt_' . $row['id'],
                'title'           => '[ITSM] [Problem #' . $row['problems_id'] . '] ' . ($row['problem_name'] ?: 'Görev'),
                'start'           => $row['begin'],
                'end'             => $row['end'] ?: $row['begin'],
                'editable'        => false,
                'is_glpi'         => true,
                'glpi_type'       => 'problem_task',
            ];
        }

        return $events;
    }

    // -----------------------------------------------------------------------
    // Project Tasks
    // -----------------------------------------------------------------------

    private static function getProjectTasks(string $start, string $end, array $user_ids): array
    {
        global $DB;

        if (!$DB->tableExists('glpi_projecttasks')) return [];

        $rows = $DB->request([
            'SELECT'    => [
                'glpi_projecttasks.id',
                'glpi_projecttasks.projects_id',
                'glpi_projecttasks.name',
                'glpi_projecttasks.plan_start_date',
                'glpi_projecttasks.plan_end_date',
                'glpi_projecttaskteams.items_id AS user_id',
            ],
            'FROM'      => 'glpi_projecttasks',
            'LEFT JOIN' => [
                'glpi_projecttaskteams' => [
                    'ON' => [
                        'glpi_projecttasks'     => 'id',
                        'glpi_projecttaskteams' => 'projecttasks_id',
                        ['AND' => ['glpi_projecttaskteams.itemtype' => 'User']],
                    ],
                ],
            ],
            'WHERE'     => [
                'glpi_projecttaskteams.items_id' => $user_ids,
                ['glpi_projecttasks.plan_start_date' => ['>', $start]],
                ['glpi_projecttasks.plan_start_date' => ['<', $end]],
            ],
        ]);

        $events = [];
        $c = self::COLORS['project_task'];

        foreach ($rows as $row) {
            if (empty($row['plan_start_date'])) continue;
            $events[] = [
                'id'              => 'glpi_pjt_' . $row['id'],
                'title'           => '[ITSM] [Proje] ' . ($row['name'] ?: 'Görev'),
                'start'           => $row['plan_start_date'],
                'end'             => $row['plan_end_date'] ?: $row['plan_start_date'],
                'editable'        => false,
                'is_glpi'         => true,
                'glpi_type'       => 'project_task',
            ];
        }

        return $events;
    }

    // -----------------------------------------------------------------------
    // Reminders (Hatırlatıcılar)
    // -----------------------------------------------------------------------

    private static function getReminders(string $start, string $end, array $user_ids): array
    {
        global $DB;

        $rows = $DB->request([
            'SELECT'    => [
                'glpi_reminders.id',
                'glpi_reminders.name',
                'glpi_reminders.begin',
                'glpi_reminders.end',
                'glpi_reminders.users_id',
            ],
            'FROM'      => 'glpi_reminders',
            'WHERE'     => [
                'glpi_reminders.users_id'   => $user_ids,
                ['glpi_reminders.begin' => ['>', $start]],
                ['glpi_reminders.begin' => ['<', $end]],
            ],
        ]);

        $events = [];
        $c = self::COLORS['reminder'];

        foreach ($rows as $row) {
            if (empty($row['begin'])) continue;
            $events[] = [
                'id'              => 'glpi_rem_' . $row['id'],
                'title'           => '[ITSM] ' . ($row['name'] ?: 'Hatırlatıcı'),
                'start'           => $row['begin'],
                'end'             => $row['end'] ?: $row['begin'],
                'editable'        => false,
                'is_glpi'         => true,
                'glpi_type'       => 'reminder',
            ];
        }

        return $events;
    }

    // -----------------------------------------------------------------------
    // Planning External Events (GLPI Planning tabindan olusturulan etkinlikler)
    // -----------------------------------------------------------------------

    private static function getPlanningExternalEvents(string $start, string $end, array $user_ids): array
    {
        global $DB;

        $rows = $DB->request([
            'SELECT'    => [
                'glpi_planningexternalevents.id',
                'glpi_planningexternalevents.name',
                'glpi_planningexternalevents.text',
                'glpi_planningexternalevents.begin',
                'glpi_planningexternalevents.end',
                'glpi_planningexternalevents.users_id',
                'glpi_planningexternalevents.background',
            ],
            'FROM'      => 'glpi_planningexternalevents',
            'WHERE'     => [
                'glpi_planningexternalevents.users_id' => $user_ids,
                ['glpi_planningexternalevents.begin'   => ['>', $start]],
                ['glpi_planningexternalevents.begin'   => ['<', $end]],
            ],
        ]);

        $events = [];

        foreach ($rows as $row) {
            if (empty($row['begin'])) continue;

            $title   = '[ITSM] ' . ($row['name'] ?: 'Etkinlik');
            $tooltip = '<b>' . htmlspecialchars($title) . '</b>';
            if (!empty($row['text'])) {
                $tooltip .= '<br>' . nl2br(htmlspecialchars(substr($row['text'], 0, 100)));
            }

            $events[] = [
                'id'       => 'glpi_ext_' . $row['id'],
                'title'    => $title,
                'start'    => $row['begin'],
                'end'      => $row['end'] ?: $row['begin'],
                'editable' => false,
                'is_glpi'  => true,
                'glpi_type'=> 'external_event',
                'tooltip'  => $tooltip,
            ];
        }

        return $events;
    }

}
