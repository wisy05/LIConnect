<?php

namespace App\Support;

/**
 * Static content for the landing page's product preview (a scaled-down
 * student dashboard). The real Student portal reads from the database.
 */
class SampleData
{
    /**
     * @return array{
     *     stats: list<array{icon: string, label: string, value: string, hint: string}>,
     *     journey: list<array{label: string, caption: string, state: string}>,
     *     logbook: list<array{date: string, task: string, hours: int, status: string}>,
     *     placement: array<string, string>,
     *     progress: array{week: int, total: int},
     *     notifications: list<array{icon: string, tone: string, title: string, text: string, time: string}>
     * }
     */
    public static function studentDashboard(): array
    {
        return [
            'stats' => [
                ['icon' => 'send', 'label' => 'Applications sent', 'value' => '5', 'hint' => '2 pending company reply'],
                ['icon' => 'check-circle', 'label' => 'Placement', 'value' => 'Confirmed', 'hint' => 'Nexora Tech · Johor Bahru'],
                ['icon' => 'book', 'label' => 'Logbook entries', 'value' => '42 / 120', 'hint' => '3 returned for correction'],
                ['icon' => 'chart', 'label' => 'Progress reports', 'value' => '2 / 4', 'hint' => 'Next due 15 Dec 2026'],
            ],
            'journey' => [
                ['label' => 'Apply', 'caption' => '5 applications', 'state' => 'done'],
                ['label' => 'Offer accepted', 'caption' => 'Nexora Tech', 'state' => 'done'],
                ['label' => 'Placement confirmed', 'caption' => 'By admin · 2 Sep', 'state' => 'done'],
                ['label' => 'Internship ongoing', 'caption' => 'Week 9 of 24', 'state' => 'current'],
                ['label' => 'Evaluation', 'caption' => 'Company & lecturer', 'state' => 'upcoming'],
            ],
            'logbook' => [
                ['date' => '18 Nov 2026', 'task' => 'Built REST API for leave module', 'hours' => 8, 'status' => 'Verified'],
                ['date' => '19 Nov 2026', 'task' => 'Unit testing & bug fixing', 'hours' => 8, 'status' => 'Pending'],
                ['date' => '20 Nov 2026', 'task' => 'Sprint review meeting', 'hours' => 6, 'status' => 'Returned'],
                ['date' => '21 Nov 2026', 'task' => 'Deploy staging server', 'hours' => 8, 'status' => 'Pending'],
            ],
            'placement' => [
                'Company' => 'Nexora Tech Sdn Bhd (Johor Bahru branch)',
                'Duration' => '01 Sep 2026 – 14 Feb 2027',
                'Company supervisor' => 'Farah Lim · 012-345 6789',
                'Faculty supervisor' => 'Dr. Safiza Kamal · FTMK',
            ],
            'progress' => ['week' => 9, 'total' => 24],
            'notifications' => [
                ['icon' => 'alert', 'tone' => 'danger', 'title' => 'Logbook 20 Nov returned', 'text' => '“Please add details of the tasks done.”', 'time' => '2h'],
                ['icon' => 'check-circle', 'tone' => 'success', 'title' => 'Progress report 2 reviewed', 'text' => 'Dr. Safiza left feedback', 'time' => '1d'],
                ['icon' => 'calendar', 'tone' => 'primary', 'title' => 'Supervisor visit scheduled', 'text' => 'Online visit · 28 Nov, 10:00 AM', 'time' => '2d'],
            ],
        ];
    }
}
