<?php

namespace App\Http\Controllers;

use App\Support\SampleData;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * HOME-01 · Landing page.
     */
    public function __invoke(): View
    {
        return view('home.index', [
            'heroStats' => [
                ['value' => '412', 'label' => 'students in LI'],
                ['value' => '186', 'label' => 'partner companies'],
                ['value' => '64', 'label' => 'faculty supervisors'],
                ['value' => '94%', 'label' => 'placement rate'],
            ],
            'portals' => [
                ['icon' => 'user', 'tone' => 'text-primary', 'title' => 'Students', 'cta' => 'Student Login', 'features' => ['Search companies & apply', 'Resume & application letter', 'Daily logbook & reports', 'Request placement change']],
                ['icon' => 'users', 'tone' => 'text-accent', 'title' => 'Faculty supervisors', 'cta' => 'Lecturer Login', 'features' => ['Monitor assigned students', 'Review progress reports', 'Physical / online visits', 'Claims up to RM 600 / visit']],
                ['icon' => 'building', 'tone' => 'text-warning', 'title' => 'Companies', 'cta' => 'Company Login', 'features' => ['Company profile & branches', 'Post internship positions', 'Review & accept applicants', 'Verify logbooks & evaluate']],
                ['icon' => 'shield', 'tone' => 'text-primary', 'title' => 'LI Office (Admin)', 'cta' => 'Admin Login', 'features' => ['Manage users & companies', 'Assign supervisors', 'Approve placements & changes', 'Reports & claim payments']],
            ],
            'steps' => [
                ['icon' => 'search', 'title' => 'Find & apply', 'text' => 'Search registered companies or request a new one, then apply with your resume & letter.'],
                ['icon' => 'check-circle', 'title' => 'Get placed', 'text' => 'Company accepts, LI office approves and assigns your faculty supervisor.'],
                ['icon' => 'book', 'title' => 'Log & report', 'text' => 'Fill the daily logbook and submit progress reports — verified online.'],
                ['icon' => 'star', 'title' => 'Get evaluated', 'text' => 'Company supervisor and lecturer evaluate your performance.'],
            ],
            'features' => [
                ['icon' => 'repeat', 'title' => 'Structured placement change', 'text' => 'Moving from KL HQ to the Johor branch? Request it online — approved by lecturer, LI office and the new company.'],
                ['icon' => 'map-pin', 'title' => 'Physical or online visits', 'text' => 'Far placement such as Kelantan? Lecturers can run an online supervision visit instead.'],
                ['icon' => 'receipt', 'title' => 'Transparent expense claims', 'text' => 'Claims up to RM 600 per visit with receipts, approval status and expected payment date.'],
            ],
            'companies' => [
                ['initials' => 'NT', 'name' => 'Nexora Tech', 'city' => 'Kuala Lumpur'],
                ['initials' => 'PD', 'name' => 'Petrodigital', 'city' => 'Johor Bahru'],
                ['initials' => 'MS', 'name' => 'MySejahtera Labs', 'city' => 'Cyberjaya'],
                ['initials' => 'AG', 'name' => 'Agrobotik', 'city' => 'Kota Bharu'],
                ['initials' => 'BF', 'name' => 'BankFirst', 'city' => 'Kuala Lumpur'],
                ['initials' => 'KR', 'name' => 'Kraftwerk', 'city' => 'Penang'],
            ],
            'preview' => SampleData::studentDashboard(),
        ]);
    }
}
